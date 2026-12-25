<?php

namespace Tests\Feature\Modules\LMS;

use App\Modules\IAM\Infrastructure\Database\Seeders\LMSLecturerWorkspaceAccessSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class LmsLecturerWorkspaceAccessSeederTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_idempotently_grants_all_refactored_lecturer_workspace_capabilities(): void
    {
        $lecturerRoleId = DB::table('iam_roles')->where('code', 'lecturer')->value('id');
        self::assertNotNull($lecturerRoleId);

        $seeder = $this->app->make(LMSLecturerWorkspaceAccessSeeder::class);
        $seeder->run();
        $firstCount = DB::table('iam_role_permissions')
            ->where('id_iam_roles', $lecturerRoleId)
            ->count();
        $seeder->run();

        self::assertSame($firstCount, DB::table('iam_role_permissions')
            ->where('id_iam_roles', $lecturerRoleId)
            ->count());

        $effectiveCodes = DB::table('iam_role_permissions as role_permission')
            ->join('iam_routes_permissions as route_permission', 'route_permission.id_iam_permissions', '=', 'role_permission.id_iam_permissions')
            ->join('iam_routes as route', 'route.id', '=', 'route_permission.id_iam_routes')
            ->where('role_permission.id_iam_roles', $lecturerRoleId)
            ->pluck('route.permission_code')
            ->unique()
            ->all();

        foreach ([
            'lms.instructor.dashboard',
            'lms.learning.course_content.index',
            'lms.learning.course_offering.workspace',
            'lms.assessment.question.index',
            'lms.assessment.grade_item.update',
            'lms.assessment.grade.batch-grade',
            'lms.assessment.quiz-attempts.answer.grade',
            'lms.monitoring.outcome_results',
            'lms.analytics.dashboard_kpi',
        ] as $permissionCode) {
            self::assertContains($permissionCode, $effectiveCodes);
        }
    }
}
