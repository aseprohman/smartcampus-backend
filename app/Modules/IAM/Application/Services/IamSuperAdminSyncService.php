<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class IamSuperAdminSyncService
{
    public function __construct(
        private readonly IamCacheService $cacheService,
    ) {}

    /**
     * @return array<string, int|string>
     */
    public function sync(): array
    {
        $superAdminRoleCode = $this->superAdminRoleCode();

        $role = IamRoles::query()
            ->active()
            ->whereRaw('LOWER(code) = ?', [$superAdminRoleCode])
            ->first();

        if (! $role instanceof IamRoles) {
            throw new RuntimeException('Role super_admin aktif tidak ditemukan.');
        }

        /** @var EloquentCollection<int, User> $superAdminUsers */
        $superAdminUsers = IamUsers::query()
            ->withTrashed()
            ->whereHas('roles', static function ($query) use ($role): void {
                $query->where('iam_roles.id', $role->getKey());
            })
            ->get(['id', 'uid']);

        $permissionIds = IamPermissions::query()
            ->active()
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $deletedAssignments = 0;

        DB::transaction(function () use ($role, $permissionIds, &$deletedAssignments): void {
            $deletedAssignments = IamRolePermissions::query()
                ->where('id_iam_roles', $role->getKey())
                ->count();

            IamRolePermissions::query()
                ->where('id_iam_roles', $role->getKey())
                ->delete();

            foreach ($permissionIds as $permissionId) {
                IamRolePermissions::query()->create([
                    'id_iam_roles' => $role->getKey(),
                    'id_iam_permissions' => $permissionId,
                ]);
            }
        });

        foreach ($superAdminUsers as $user) {
            $this->cacheService->invalidateUser((string) $user->getKey());
        }

        return [
            'role_id' => (int) $role->getKey(),
            'role_code' => (string) $role->code,
            'permissions_total' => count($permissionIds),
            'assignments_created' => count($permissionIds),
            'assignments_deleted' => $deletedAssignments,
            'super_admin_users_invalidated' => $superAdminUsers->count(),
        ];
    }

    private function superAdminRoleCode(): string
    {
        return strtolower(trim((string) config('iam.super_admin.role_code', 'super_admin')));
    }
}
