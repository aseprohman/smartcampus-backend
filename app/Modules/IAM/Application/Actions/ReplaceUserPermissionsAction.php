<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\PermissionGroupResolver;
use App\Modules\IAM\Application\Services\SecurityEventService;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserPermissions;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class ReplaceUserPermissionsAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
        private SecurityEventService $securityEvents,
        private IamCacheService $cacheService,
        private SystemRecordGuardService $systemRecords,
        private PermissionGroupResolver $groupResolver,
    ) {}

    /**
     * @param array<int, array{permission_id: string, is_allowed: bool}> $permissions
     */
    public function execute(IamUsers $user, array $permissions, ?IamUsers $actor = null): IamUsers
    {
        $before = $this->snapshot($user);

        $user = $this->transactions->run(function () use ($user, $permissions): IamUsers {
            $this->systemRecords->assertCanAssign($user, 'user');
            $permissions = $this->normalizePermissions($permissions);
            $resolvedPermissions = $this->resolvePermissions($permissions);

            foreach ($resolvedPermissions as $permission) {
                $this->systemRecords->assertCanAssign($permission, 'permission');
            }

            IamUserPermissions::query()
                ->where('id_iam_users', $user->getKey())
                ->delete();

            foreach ($permissions as $permissionPayload) {
                $permission = $resolvedPermissions[$permissionPayload['permission_id']];

                $userPermission = new IamUserPermissions();
                $userPermission->id_iam_users = $user->getKey();
                $userPermission->id_iam_permissions = $permission->getKey();
                $userPermission->is_allowed = $permissionPayload['is_allowed'];
                $userPermission->saveOrFail();
            }

            return $user->load(['profile', 'roles', 'directPermissions', 'accessScopes']);
        });

        $this->afterCommit($user, $before, $actor?->getKey(), $permissions);

        return $user;
    }

    /**
     * @param array<int, array{permission_id: string, is_allowed: bool}> $permissions
     * @return array<int, array{permission_id: string, is_allowed: bool}>
     */
    private function normalizePermissions(array $permissions): array
    {
        $normalized = [];

        foreach ($permissions as $permission) {
            if (! is_array($permission)) {
                throw new ApiException('Each direct permission payload must be an object.', 422, ErrorCode::VALIDATION_ERROR->value);
            }

            $permissionId = trim((string) ($permission['permission_id'] ?? ''));

            if ($permissionId === '') {
                throw new ApiException('Permission id is required.', 422, ErrorCode::VALIDATION_ERROR->value);
            }

            $normalized[$permissionId] = [
                'permission_id' => $permissionId,
                'is_allowed' => (bool) ($permission['is_allowed'] ?? false),
            ];
        }

        return array_values($normalized);
    }

    /**
     * @param array<int, array{permission_id: string, is_allowed: bool}> $permissions
     * @return array<string, Permission>
     */
    private function resolvePermissions(array $permissions): array
    {
        if ($permissions === []) {
            return [];
        }

        $permissionIds = array_values(array_unique(array_map(
            static fn (array $permission): string => $permission['permission_id'],
            $permissions
        )));

        $resolved = $this->groupResolver->resolvePermissionIds($permissionIds);
        $groupIds = $resolved['group_ids'];

        $resolvedPermissions = IamPermissions::query()
            ->whereKey($groupIds)
            ->where('status', 'active')
            ->get()
            ->keyBy(fn (IamPermissions $permission): string => (string) $permission->getKey());

        if ($resolvedPermissions->count() !== count($groupIds)) {
            throw (new ModelNotFoundException())->setModel(IamPermissions::class, $groupIds);
        }

        $groupIdMap = [];

        foreach ($permissions as $permission) {
            $requestedPermission = IamPermissions::query()->find($permission['permission_id']);
            if (! $requestedPermission instanceof IamPermissions) {
                continue;
            }

            $group = $this->groupResolver->canonicalGroupForPermission($requestedPermission);
            $groupIdMap[$permission['permission_id']] = (string) $group->getKey();
        }

        $result = [];
        foreach ($permissions as $permission) {
            $groupId = $groupIdMap[$permission['permission_id']] ?? $permission['permission_id'];
            $result[$permission['permission_id']] = $resolvedPermissions[$groupId];
        }

        return $result;
    }

    /**
     * @return array<int, array{permission_id: string, route_codes: array<int, string>, is_allowed: bool}>
     */
    private function snapshot(IamUsers $user): array
    {
        return $user->loadMissing(['directPermissions'])->directPermissions
            ->map(static fn (IamPermissions $permission): array => [
                'permission_id' => (string) $permission->getKey(),
                'route_codes' => $permission->routeCodes(),
                'is_allowed' => (bool) ($permission->pivot?->is_allowed ?? true),
            ])
            ->values()
            ->all();
    }

    /**
     * @param array<int, array{permission_id: string, is_allowed: bool}> $permissions
     */
    private function afterCommit(IamUsers $user, array $before, ?string $actorId, array $permissions): void
    {
        $this->cacheService->invalidateUser((string) $user->getKey());
        $this->auditLogger->log(
            action: 'iam.user.permissions.replaced',
            actorId: $actorId,
            entityType: 'iam_user',
            entityId: (string) $user->getKey(),
            before: ['direct_permissions' => $before],
            after: ['direct_permissions' => $this->snapshot($user)],
            metadata: ['permissions' => $permissions],
            summary: 'IAM user direct permissions replaced',
        );
        $this->securityEvents->log(
            eventType: 'authorization',
            action: 'iam.user.permissions.replaced',
            status: 'success',
            actorId: $actorId,
            entityType: 'iam_user',
            entityId: (string) $user->getKey(),
            metadata: ['permissions' => $permissions],
            summary: 'IAM user direct permissions replaced'
        );
    }
}
