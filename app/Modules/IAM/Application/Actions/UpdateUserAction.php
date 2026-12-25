<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\DTO\UpdateUserData;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\IamUserMappingSynchronizer;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Hash;

final readonly class UpdateUserAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
        private IamCacheService $cacheService,
        private SystemRecordGuardService $systemRecords,
        private IamUserMappingSynchronizer $mappingSynchronizer,
    ) {}

    public function execute(IamUsers $user, UpdateUserData $data, ?IamUsers $actor = null): IamUsers
    {
        $before = $this->auditLogger->snapshotModel($user);

        $user = $this->transactions->run(function () use ($user, $data): IamUsers {
            $this->systemRecords->assertCanUpdate($user, 'user');

            if ($data->username !== null) {
                $user->username = $data->username;
            }

            if ($data->email !== null) {
                $user->email = $data->email;
            }

            if ($data->password !== null) {
                $user->password_hash = Hash::make($data->password);
            }

            if ($data->status !== null) {
                $user->status = $this->normalizeString($data->status, (string) $user->status);
            }

            if ($data->userType !== null) {
                $user->user_type = $this->normalizeString($data->userType, (string) $user->user_type);
            }

            if ($data->passwordPolicyId !== null) {
                $user->id_iam_password_policies = $this->resolvePasswordPolicyId($data->passwordPolicyId);
            }

            if ($data->isAssignable !== null) {
                $user->is_assignable = $data->isAssignable;
            }

            if ($data->mustChangePassword !== null) {
                $user->must_change_password = $data->mustChangePassword;
            }

            if ($data->metadata !== null) {
                $user->metadata = $data->metadata;
            }

            $user->saveOrFail();

            if ($data->roleIds !== null) {
                $this->syncRoles($user, $data->roleIds);
            }

            $this->mappingSynchronizer->sync(
                $user,
                $user->roles()->get(),
                $data->mahasiswaId,
                $data->dosenStaffId,
                $data->pmbCalonId,
            );

            return $user->load(['profile', 'mapping', 'roles', 'directPermissions', 'accessScopes']);
        });

        $this->afterCommit('user.updated', $user, $before, [
            'actor_id' => $actor?->getKey(),
            'role_ids' => $data->roleIds,
        ]);

        return $user;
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

    private function syncRoles(IamUsers $user, array $roleIds): void
    {
        $roleIds = $this->normalizeIds($roleIds);
        $systemRoleIds = $user->roles()
            ->where('iam_roles.is_system', true)
            ->pluck('iam_roles.id')
            ->map(static fn ($id): string => (string) $id)
            ->all();
        $roleIds = array_values(array_unique([...$roleIds, ...$systemRoleIds]));
        $roles = $this->resolveRoles($roleIds);

        foreach ($roles as $role) {
            if (in_array((string) $role->getKey(), $systemRoleIds, true)) {
                continue;
            }
            $this->systemRecords->assertCanUseRoleForUserAssignment($role);
        }

        IamUserRoles::query()
            ->where('id_iam_users', $user->getKey())
            ->whereNotIn('id_iam_roles', $systemRoleIds)
            ->delete();

        foreach ($roles as $role) {
            if ($user->userRoles()->where('id_iam_roles', $role->getKey())->exists()) {
                continue;
            }
            $userRole = new IamUserRoles;
            $userRole->id_iam_users = $user->getKey();
            $userRole->id_iam_roles = $role->getKey();
            $userRole->saveOrFail();
        }
    }

    /**
     * @param  array<int, string>  $roleIds
     * @return array<int, IamRoles>
     */
    private function resolveRoles(array $roleIds): array
    {
        if ($roleIds === []) {
            return [];
        }

        $roles = IamRoles::query()
            ->whereKey($roleIds)
            ->where('status', 'active')
            ->get()
            ->keyBy(fn (IamRoles $role): string => (string) $role->getKey());

        if ($roles->count() !== count($roleIds)) {
            throw (new ModelNotFoundException)->setModel(IamRoles::class, $roleIds);
        }

        return $roles->values()->all();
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

    protected function afterCommit(string $event, IamUsers $user, array $before, array $context = []): void
    {
        $this->cacheService->invalidateUser((string) $user->getKey());
        $this->auditLogger->recordMutation(
            action: $event,
            entity: $user,
            before: $before,
            after: $this->auditLogger->snapshotModel($user),
            context: [
                'actor_id' => $context['actor_id'] ?? null,
                'entity_type' => 'iam_user',
            ],
            metadata: [
                'role_ids' => $context['role_ids'] ?? [],
            ],
            summary: 'IAM user updated',
        );
    }
}
