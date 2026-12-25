<?php

namespace App\Modules\IAM\Infrastructure\Database\Seeders;

use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsersMapping;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Idempotent bootstrap for the student portal IAM boundary.
 *
 * This focused seeder may be run on an existing local database without
 * reseeding unrelated business modules.
 */
final class IAMStudentPortalSeeder extends Seeder
{
    public function run(): void
    {
        $this->assertRequiredTables();

        $this->call([
            IAMRoleSeeder::class,
            IAMRoutePermissionSeeder::class,
            IAMRolePermissionSeeder::class,
            IAMStudentRoleAccessSeeder::class,
            IAMWorkspaceMenuSeeder::class,
        ]);

        $studentRole = IamRoles::query()
            ->active()
            ->where('code', 'student')
            ->first();

        if (! $studentRole instanceof IamRoles) {
            throw new RuntimeException('Active student role was not created.');
        }

        $assignedUsers = 0;
        IamUsersMapping::query()
            ->whereNotNull('id_mahasiswa')
            ->whereNotNull('id_iam_users')
            ->orderBy('id')
            ->chunkById(250, function ($mappings) use ($studentRole, &$assignedUsers): void {
                foreach ($mappings as $mapping) {
                    $assignedUsers += DB::table('iam_user_roles')->insertOrIgnore([
                        'id_iam_users' => $mapping->id_iam_users,
                        'id_iam_roles' => $studentRole->getKey(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });

        if (app()->bound(IamCacheService::class)) {
            $cache = app(IamCacheService::class);
            $cache->invalidateRoutePermissions();
            $cache->invalidateRolePermissions((string) $studentRole->getKey());
            $cache->invalidateMenus();
        }

        $this->command?->info(sprintf(
            'Student portal IAM bootstrap complete; %d mapped user(s) received the student role.',
            $assignedUsers,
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
            'iam_users',
            'iam_users_mapping',
            'iam_user_roles',
            'iam_workspaces',
            'iam_workspace_menus',
            'iam_role_workspaces',
            'iam_role_workspace_menus',
        ] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException(sprintf('Required IAM table [%s] does not exist.', $table));
            }
        }
    }
}
