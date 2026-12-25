<?php

namespace App\Modules\Akademik\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class StudyPlanSubmissionWorkflowAccessSeeder extends Seeder
{
    /** @var array<string, string> */
    private const ROLE_ROUTE_PERMISSIONS = [
        'student' => 'akademik.krs.register.submit',
        'operator' => 'system.workflows.inbox.decide',
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::ROLE_ROUTE_PERMISSIONS as $roleCode => $permissionCode) {
                $roleId = DB::table('iam_roles')->where('code', $roleCode)->where('status', 'active')->value('id');
                $permissionId = DB::table('iam_routes as routes')
                    ->join('iam_routes_permissions as bindings', 'bindings.id_iam_routes', '=', 'routes.id')
                    ->where('routes.permission_code', $permissionCode)
                    ->value('bindings.id_iam_permissions');
                if ($roleId === null || $permissionId === null) {
                    throw new RuntimeException("Workflow sample access prerequisite is missing for role [{$roleCode}].");
                }

                DB::table('iam_role_permissions')->insertOrIgnore([
                    'id_iam_roles' => $roleId,
                    'id_iam_permissions' => $permissionId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }
}
