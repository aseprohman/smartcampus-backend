<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\PermissionGroupResolver;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Application\Services\WorkspaceMenuPermissionConsistencyService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use InvalidArgumentException;

final readonly class ReplaceRolePermissionsAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamCacheService $cacheService,
        private IamAuditLoggerService $auditLogger,
        private SystemRecordGuardService $systemRecords,
        private PermissionGroupResolver $groupResolver,
        private WorkspaceMenuPermissionConsistencyService $workspaceMenus,
    ) {}

    public function execute(string $roleId, array $permissionIds, ?string $actorId = null, ?callable $afterCommit = null): IamRoles
    {
        $before = [];

        $role = $this->transactions->run(function () use ($roleId, $permissionIds, $actorId, &$before): IamRoles {
            $role = IamRoles::query()->findOrFail($roleId);
            $this->systemRecords->assertNotLocked($role, 'role');
            // System roles are protected from role-attribute/workspace/scope changes,
            // but their permission bundle is intentionally editable by authorized IAM actors.
            if (! $role->isSystemRecord()) {
                $this->systemRecords->assertCanAssign($role, 'role');
            }
            $before = $this->snapshot($role);

            $normalizedPermissionIds = $this->normalizeIds($permissionIds['permission_ids'] ?? $permissionIds);

            $resolved = $this->groupResolver->resolvePermissionIds($normalizedPermissionIds);
            $groupIds = $resolved['group_ids'];
            $permissions = IamPermissions::query()
                ->active()
                ->whereIn('id', $groupIds)
                ->get()
                ->keyBy(fn (IamPermissions $permission): string => (string) $permission->id);

            $missingPermissionIds = array_values(array_diff($groupIds, array_keys($permissions->all())));
            if ($missingPermissionIds !== []) {
                throw new InvalidArgumentException('One or more permissions do not exist or are inactive.');
            }

            foreach ($permissions as $permission) {
                $this->systemRecords->assertCanAssign($permission, 'permission');
            }

            IamRolePermissions::query()
                ->where('id_iam_roles', $role->getKey())
                ->delete();

            foreach ($groupIds as $permissionId) {
                $rolePermission = new IamRolePermissions;
                $rolePermission->id_iam_roles = $role->getKey();
                $rolePermission->id_iam_permissions = $permissionId;
                $rolePermission->saveOrFail();
            }

            $this->workspaceMenus->pruneRoleAssignments($role->getKey(), $groupIds);

            $role->updated_by = $actorId;
            $role->save();

            return $role->refresh()->load('permissions');
        });

        $this->cacheService->invalidateRolePermissions((string) $role->id);

        $this->dispatchHook($afterCommit, [
            'action' => 'iam.role.permissions.replaced',
            'entity' => $role,
            'actor_id' => $actorId,
            'before' => $before,
            'permission_ids' => $role->permissions->pluck('id')->values()->all(),
        ]);

        return $role;
    }

    /**
     * @return array<int, string>
     */
    private function normalizeIds(array $ids): array
    {
        $ids = array_map(static fn (mixed $value): string => trim((string) $value), $ids);
        $ids = array_values(array_filter($ids, static fn (string $value): bool => $value !== '' && ctype_digit($value)));

        return array_values(array_unique($ids));
    }

    private function dispatchHook(?callable $afterCommit, array $payload): void
    {
        $this->auditLogger->recordMutation(
            action: (string) $payload['action'],
            entity: $payload['entity'],
            before: ['permissions' => $payload['before'] ?? []],
            after: ['permissions' => $this->snapshot($payload['entity'])],
            context: [
                'actor_id' => $payload['actor_id'] ?? null,
                'entity_type' => 'iam_role',
            ],
            metadata: ['permission_ids' => $payload['permission_ids'] ?? []],
            summary: 'IAM role permissions replaced',
        );

        if ($afterCommit === null) {
            return;
        }

        $afterCommit($payload);
    }

    /**
     * @return array<int, array{id: string, route_codes: array<int, string>, name: string}>
     */
    private function snapshot(IamRoles $role): array
    {
        return $role->loadMissing(['permissions'])->permissions
            ->map(static fn (IamPermissions $permission): array => [
                'id' => (string) $permission->getKey(),
                'route_codes' => $permission->routeCodes(),
                'name' => (string) $permission->name,
            ])
            ->values()
            ->all();
    }
}
