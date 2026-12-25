<?php

namespace App\Modules\IAM\Infrastructure\Database\Seeders;

use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Adds the LMS lecturer-workspace permissions without removing unrelated
 * lecturer grants owned by the general IAM role seeder.
 */
final class LMSLecturerWorkspaceAccessSeeder extends Seeder
{
    /** @var list<string> */
    private const PERMISSION_CODES = [
        'lms.instructor.dashboard',
        'lms.instructor.grading_queue',
        'lms.instructor.gradebook',
        'lms.instructor.monitoring',
        'lms.instructor.exceptions',
        'lms.learning.course_content.index',
        'lms.learning.course_offering.workspace',
        'lms.learning.course_offering.sync-rps',
        'lms.learning.course_offering.sync-participants',
        'lms.learning.section.index',
        'lms.learning.section.show',
        'lms.learning.section.store',
        'lms.learning.section.update',
        'lms.learning.section.destroy',
        'lms.learning.activity.index',
        'lms.learning.activity.show',
        'lms.learning.activity.store',
        'lms.learning.activity.update',
        'lms.learning.activity.destroy',
        'lms.learning.activity.replace.content',
        'lms.learning.activity.content.detach',
        'lms.learning.discussion.index',
        'lms.learning.discussion.show',
        'lms.learning.discussion.store',
        'lms.learning.discussion.update',
        'lms.learning.discussion.destroy',
        'lms.learning.assignment.index',
        'lms.learning.assignment.show',
        'lms.learning.assignment.store',
        'lms.learning.assignment.update',
        'lms.learning.assignment.destroy',
        'lms.assessment.quiz.index',
        'lms.assessment.quiz.show',
        'lms.assessment.quiz.store',
        'lms.assessment.quiz.update',
        'lms.assessment.quiz.destroy',
        'lms.assessment.quiz.question.assign',
        'lms.assessment.quiz.question.unassign',
        'lms.assessment.question.index',
        'lms.assessment.quiz_attempt.index',
        'lms.assessment.quiz_attempt.show',
        'lms.assessment.quiz-attempts.answer.grade',
        'lms.assessment.quiz-attempt.graded',
        'lms.assessment.grade.index',
        'lms.assessment.grade.show',
        'lms.assessment.grade.update',
        'lms.assessment.grade.batch-grade',
        'lms.assessment.grade.reopen',
        'lms.assessment.grade_item.index',
        'lms.assessment.grade_item.show',
        'lms.assessment.grade_item.store',
        'lms.assessment.grade_item.update',
        'lms.assessment.grade_item.destroy',
        'lms.assessment.submission.index',
        'lms.assessment.submission.show',
        'lms.assessment.submission.graded',
        'lms.assessment.submission.resubmission-required',
        'lms.monitoring.outcome_results',
        'lms.analytics.dashboard_kpi',
    ];

    public function run(): void
    {
        $this->assertRequiredTables();

        $lecturer = IamRoles::query()
            ->active()
            ->where('code', 'lecturer')
            ->first();
        if (! $lecturer instanceof IamRoles) {
            throw new RuntimeException('Active lecturer role does not exist. Run IAMRoleSeeder first.');
        }

        $permissionIds = DB::table('iam_routes_permissions as route_permission')
            ->join('iam_routes as route', 'route.id', '=', 'route_permission.id_iam_routes')
            ->join('iam_permissions as permission', 'permission.id', '=', 'route_permission.id_iam_permissions')
            ->whereIn('route.permission_code', self::PERMISSION_CODES)
            ->where('permission.status', 'active')
            ->whereNull('permission.deleted_at')
            ->pluck('route_permission.id_iam_permissions')
            ->map(static fn (mixed $id): string => (string) $id)
            ->unique()
            ->values()
            ->all();

        $missingCodes = array_values(array_diff(
            self::PERMISSION_CODES,
            DB::table('iam_routes as route')
                ->join('iam_routes_permissions as route_permission', 'route_permission.id_iam_routes', '=', 'route.id')
                ->whereIn('route.permission_code', self::PERMISSION_CODES)
                ->pluck('route.permission_code')
                ->unique()
                ->all(),
        ));
        if ($missingCodes !== []) {
            throw new RuntimeException(
                'LMS route-permission binding belum tersedia: '.implode(', ', $missingCodes)
                .'. Jalankan IAMRoutePermissionSeeder dan iam:permissions:sync terlebih dahulu.',
            );
        }

        $roleId = (string) $lecturer->getKey();
        $inserted = 0;
        DB::transaction(function () use ($roleId, $permissionIds, &$inserted): void {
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
            'LMS lecturer workspace access synchronized: %d permission groups resolved, %d grants inserted.',
            count($permissionIds),
            $inserted,
        ));
    }

    private function assertRequiredTables(): void
    {
        foreach (['iam_roles', 'iam_permissions', 'iam_routes', 'iam_routes_permissions', 'iam_role_permissions'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException(sprintf('Required IAM table [%s] does not exist.', $table));
            }
        }
    }
}
