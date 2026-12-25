<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class ReplaceUserRolesAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
        private IamCacheService $cacheService,
        private SystemRecordGuardService $systemRecords,
    ) {}

    public function execute(IamUsers $user, array $roleIds, ?IamUsers $actor = null): IamUsers
    {
        $before = $this->snapshot($user);

        $user = $this->transactions->run(function () use ($user, $roleIds): IamUsers {
            $this->systemRecords->assertCanAssign($user, 'user');
            $roleIds = $this->normalizeIds($roleIds);
            $roles = $this->resolveRoles($roleIds);

            foreach ($roles as $role) {
                $this->systemRecords->assertCanUseRoleForUserAssignment($role);
            }

            IamUserRoles::query()
                ->where('id_iam_users', $user->getKey())
                ->delete();

            foreach ($roles as $role) {
                $userRole = new IamUserRoles();
                $userRole->id_iam_users = $user->getKey();
                $userRole->id_iam_roles = $role->getKey();
                $userRole->saveOrFail();
            }

            return $user->load(['profile', 'roles', 'directPermissions', 'accessScopes']);
        });

        $this->afterCommit('user.roles.replaced', $user, $before, [
            'actor_id' => $actor?->getKey(),
            'role_ids' => $roleIds,
        ]);

        return $user;
    }

    /**
     * @param array<int, string> $roleIds
     * @return array<int, Role>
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
            throw (new ModelNotFoundException())->setModel(IamRoles::class, $roleIds);
        }

        return $roles->values()->all();
    }

    /**
     * @param array<int, string> $ids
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
            before: ['roles' => $before],
            after: ['roles' => $this->snapshot($user)],
            context: [
                'actor_id' => $context['actor_id'] ?? null,
                'entity_type' => 'iam_user',
            ],
            metadata: ['role_ids' => $context['role_ids'] ?? []],
            summary: 'IAM user roles replaced',
        );
    }

    /**
     * @return array<int, array{id: string, code: string, name: string}>
     */
    private function snapshot(IamUsers $user): array
    {
        return $user->loadMissing(['roles'])->roles
            ->map(static fn (IamRoles $role): array => [
                'id' => (string) $role->getKey(),
                'code' => (string) $role->code,
                'name' => (string) $role->name,
            ])
            ->values()
            ->all();
    }
}
