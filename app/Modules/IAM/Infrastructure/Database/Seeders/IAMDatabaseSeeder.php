<?php

namespace App\Modules\IAM\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;

final class IAMDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            IAMAccessScopeTypeSeeder::class,
            IAMOAuthScopeSeeder::class,
            IAMIdentityProviderSeeder::class,
            IAMPasswordPolicySeeder::class,
            IAMRoleSeeder::class,
            IAMPermissionSeeder::class,
            IAMRoutePermissionSeeder::class,
            IAMRolePermissionSeeder::class,
            LMSLecturerWorkspaceAccessSeeder::class,
            IAMStudentRoleAccessSeeder::class,
            IAMWorkspaceMenuSeeder::class,
            IAMOAuthClientSeeder::class,
            IAMSuperAdminSeeder::class,
        ]);
    }
}
