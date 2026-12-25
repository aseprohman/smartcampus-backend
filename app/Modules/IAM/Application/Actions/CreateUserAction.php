<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\DTO\CreateUserData;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\IamUserMappingSynchronizer;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserProfiles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Hash;

final readonly class CreateUserAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
        private IamCacheService $cacheService,
        private SystemRecordGuardService $systemRecords,
        private IamUserMappingSynchronizer $mappingSynchronizer,
    ) {}

    public function execute(CreateUserData $data, ?IamUsers $actor = null): IamUsers
    {
        $user = $this->transactions->run(function () use ($data): IamUsers {
            $user = new IamUsers;
            $user->username = $data->username;
            $user->email = $data->email;
            $user->password_hash = Hash::make($data->password);
            $user->status = $this->normalizeString($data->status, 'active');
            $user->user_type = $this->normalizeString($data->userType, 'user');
            $user->id_iam_password_policies = $this->resolvePasswordPolicyId($data->passwordPolicyId);
            $user->is_assignable = $data->isAssignable ?? true;
            $user->must_change_password = $data->mustChangePassword ?? false;
            $user->metadata = $data->metadata;
            $user->saveOrFail();

            $profile = new IamUserProfiles;
            $profile->id_iam_users = $user->getKey();
            $profile->saveOrFail();

            $this->syncRoles($user, $data->roleIds);
            $this->mappingSynchronizer->sync(
                $user,
                $user->roles()->get(),
                $data->mahasiswaId,
                $data->dosenStaffId,
                $data->pmbCalonId,
            );

            return $user->load(['profile', 'mapping', 'roles', 'directPermissions', 'accessScopes']);
        });

        $this->afterCommit('user.created', $user, [
            'actor_id' => $actor?->getKey(),
            'role_ids' => $data->roleIds,
        ]);

        return $user;
    }

    private function syncRoles(IamUsers $user, array $roleIds): void
    {
        $roleIds = $this->normalizeIds($roleIds);

        if ($roleIds === []) {
            return;
        }

        $roles = IamRoles::query()
            ->whereKey($roleIds)
            ->where('status', 'active')
            ->get()
            ->keyBy(fn (IamRoles $role): string => (string) $role->getKey());

        if ($roles->count() !== count($roleIds)) {
            throw (new ModelNotFoundException)->setModel(IamRoles::class, $roleIds);
        }

        foreach ($roles as $role) {
            $this->systemRecords->assertCanUseRoleForUserAssignment($role);
        }

        foreach ($roleIds as $roleId) {
            if ($user->userRoles()->where('id_iam_roles', $roleId)->exists()) {
                continue;
            }

            $userRole = new IamUserRoles;
            $userRole->id_iam_users = $user->getKey();
            $userRole->id_iam_roles = $roleId;
            $userRole->saveOrFail();
        }
    }

    private function resolvePasswordPolicyId(?string $passwordPolicyId): ?string
    {
        if ($passwordPolicyId === null || $passwordPolicyId === '') {
            return null;
        }

        $exists = IamPasswordPolicies::query()
            ->whereKey($passwordPolicyId)
            ->where('status', 'active')
            ->exists();

        if (! $exists) {
            throw (new ModelNotFoundException)->setModel(IamPasswordPolicies::class, [$passwordPolicyId]);
        }

        return $passwordPolicyId;
    }

    private function normalizeString(?string $value, string $default): string
    {
        $value = trim((string) $value);

        return $value === '' ? $default : strtolower($value);
    }

    /**
     * @param  array<int, string>  $ids
     * @return array<int, string>
     */
    private function normalizeIds(array $ids): array
    {
        $normalized = [];

        foreach ($ids as $id) {
            $id = trim((string) $id);

            if ($id === '' || in_array($id, $normalized, true)) {
                continue;
            }

            $normalized[] = $id;
        }

        return $normalized;
    }

    protected function afterCommit(string $event, IamUsers $user, array $context = []): void
    {
        $this->cacheService->invalidateUser((string) $user->getKey());
        $this->auditLogger->log(
            action: $event,
            actorId: $context['actor_id'] ?? null,
            entityType: 'iam_user',
            entityId: (string) $user->getKey(),
            after: $user->toArray(),
            metadata: [
                'role_ids' => $context['role_ids'] ?? [],
            ],
            summary: 'IAM user created',
        );
    }
}
