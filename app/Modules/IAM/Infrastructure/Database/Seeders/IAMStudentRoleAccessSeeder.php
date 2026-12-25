<?php

namespace App\Modules\IAM\Infrastructure\Database\Seeders;

use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Domain\Support\StudentRoleAccessPolicy;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Owns the complete permission set for the student role.
 *
 * Running this seeder is intentionally destructive only for student role
 * permissions: stale grants are removed and the calculated allow-list wins.
 */
final class IAMStudentRoleAccessSeeder extends Seeder
{
    public function run(): void
    {
        $this->assertRequiredTables();

        $studentRole = IamRoles::query()
            ->active()
            ->where('code', 'student')
            ->first();

        if (! $studentRole instanceof IamRoles) {
            throw new RuntimeException('Active student role does not exist. Run IAMRoleSeeder first.');
        }

        $permissionIds = DB::table('iam_routes_permissions as route_permission')
            ->join('iam_routes as route', 'route.id', '=', 'route_permission.id_iam_routes')
            ->join('iam_permissions as permission', 'permission.id', '=', 'route_permission.id_iam_permissions')
            ->where('permission.status', 'active')
            ->whereNull('permission.deleted_at')
            ->get([
                'route_permission.id_iam_permissions as permission_id',
                'route.permission_code',
                'route.method',
            ])
            ->filter(static fn (object $row): bool => StudentRoleAccessPolicy::allows(
                (string) $row->permission_code,
                (string) $row->method,
            ))
            ->pluck('permission_id')
            ->map(static fn (mixed $id): string => (string) $id)
            ->unique()
            ->values()
            ->all();

        $roleId = (string) $studentRole->getKey();
        $removed = 0;
        $inserted = 0;

        DB::transaction(function () use ($roleId, $permissionIds, &$removed, &$inserted): void {
            $stale = DB::table('iam_role_permissions')->where('id_iam_roles', $roleId);

            if ($permissionIds !== []) {
                $stale->whereNotIn('id_iam_permissions', $permissionIds);
            }

            $removed = $stale->delete();
            $timestamp = now();

            foreach ($permissionIds as $permissionId) {
                $inserted += DB::table('iam_role_permissions')->insertOrIgnore([
                    'id_iam_roles' => $roleId,
                    'id_iam_permissions' => $permissionId,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
            }
        });

        if (app()->bound(IamCacheService::class)) {
            app(IamCacheService::class)->invalidateRolePermissions($roleId);
        }

        $this->command?->info(sprintf(
            'Student role access synchronized: %d allowed, %d inserted, %d stale removed.',
            count($permissionIds),
            $inserted,
            $removed,
        ));
    }

    private function assertRequiredTables(): void
    {
        foreach ([
            'iam_roles',
            'iam_permissions',
            'iam_routes',
            'iam_routes_permissions',
            'iam_role_permissions',
        ] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException(sprintf('Required IAM table [%s] does not exist.', $table));
            }
        }
    }
}
