<?php

namespace App\Modules\IAM\Infrastructure\Database\Seeders;

use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

final class IAMRolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        if (
            ! Schema::hasTable('iam_role_permissions')
            || ! Schema::hasTable('iam_roles')
            || ! Schema::hasTable('iam_permissions')
        ) {
            return;
        }

        DB::transaction(function (): void {
            $rolePermissionMap = $this->rolePermissionMap();
            $allPermissionCodes = $this->allPermissionCodes($rolePermissionMap);

            $permissionIdsByCode = IamRoutesPermissions::query()
                ->select('iam_routes_permissions.id_iam_permissions', 'iam_routes.permission_code')
                ->join('iam_routes', 'iam_routes.id', '=', 'iam_routes_permissions.id_iam_routes')
                ->whereIn('iam_routes.permission_code', $allPermissionCodes)
                ->get()
                ->mapWithKeys(static fn (IamRoutesPermissions $routePermission): array => [
                    (string) $routePermission->permission_code => (string) $routePermission->id_iam_permissions,
                ])
                ->all();

            $allPermissionIds = IamPermissions::query()
                ->active()
                ->whereHas('routePermissions')
                ->pluck('id')
                ->map(static fn (mixed $id): string => (string) $id)
                ->all();

            $rolesByCode = IamRoles::query()
                ->whereIn('code', array_keys($rolePermissionMap))
                ->get(['id', 'code'])
                ->keyBy(static fn (IamRoles $role): string => (string) $role->code);

            foreach ($rolePermissionMap as $roleCode => $permissionCodes) {
                $role = $rolesByCode->get($roleCode);

                if (! $role instanceof IamRoles) {
                    continue;
                }

                $permissionIds = $roleCode === 'super_admin'
                    ? $allPermissionIds
                    : $this->resolvePermissionIds($permissionCodes, $permissionIdsByCode);

                $this->syncRolePermissions((string) $role->id, $permissionIds);
            }
        });
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function rolePermissionMap(): array
    {
        return [
            $this->superAdminRoleCode() => [],
            'iam_admin' => [
                'iam.auth.logout',
                'iam.access_management.summary',
                'iam.user.access_overview.view',
                'iam.role.access_overview.view',
                'iam.permission.usage.view',
                'iam.access_scope_type.index',
                'iam.access_scope_type.show',
                'iam.access_scope_type.store',
                'iam.access_scope_type.update',
                'iam.access_scope_type.destroy',
                'iam.access_scope_type.activate',
                'iam.access_scope_type.deactivate',
                'iam.oauth_scope.index',
                'iam.oauth_scope.show',
                'iam.oauth_scope.store',
                'iam.oauth_scope.update',
                'iam.oauth_scope.destroy',
                'iam.oauth_scope.activate',
                'iam.oauth_scope.deactivate',
                'iam.role.index',
                'iam.role.show',
                'iam.role.store',
                'iam.role.update',
                'iam.role.destroy',
                'iam.role.permissions.replace',
                'iam.role_permission.index',
                'iam.role_permission.show',
                'iam.role_permission.bulk',
                'iam.role_permission.store',
                'iam.role_permission.update',
                'iam.role_permission.destroy',
                'iam.role.access_scope_rules.view',
                'iam.role.access_scope_rules.replace',
                'iam.permission.index',
                'iam.permission.show',
                'iam.permission.store',
                'iam.permission.update',
                'iam.permission.destroy',
                'iam.routes_on_permissions.index',
                'iam.routes_on_permissions.store',
                'iam.routes_on_permissions.delete',
                'iam.route_permission.index',
                'iam.route_permission.show',
                'iam.route_permission.lookup',
                'iam.route_permission.sync',
                'iam.user.index',
                'iam.user.show',
                'iam.user.store',
                'iam.user.update',
                'iam.user.destroy',
                'iam.user.roles.assign',
                'iam.user.roles.replace',
                'iam.user.roles.revoke',
                'iam.user.permissions.view',
                'iam.user.permissions.replace',
                'iam.user.profile.view',
                'iam.user.profile.update',
                'iam.user.scopes.replace',
            ],
            'security_admin' => [
                'iam.auth.logout',
                'iam.oauth.tokens.revoke',
                'iam.password_policy.index',
                'iam.password_policy.default',
                'iam.password_policy.active_default',
                'iam.password_policy.show',
                'iam.password_policy.store',
                'iam.password_policy.update',
                'iam.password_policy.destroy',
                'iam.password_policy.set_default',
                'iam.password_policy.activate',
                'iam.password_policy.deactivate',
                'iam.identity_provider.index',
                'iam.identity_provider.show',
                'iam.identity_provider.store',
                'iam.identity_provider.update',
                'iam.identity_provider.enable',
                'iam.identity_provider.disable',
                'iam.identity_provider.destroy',
                'iam.identity_provider.restore',
                'iam.identity_provider.test',
                'iam.oauth_client.index',
                'iam.oauth_client.show',
                'iam.oauth_client.store',
                'iam.oauth_client.update',
                'iam.oauth_client.rotate_secret',
                'iam.oauth_client.activate',
                'iam.oauth_client.deactivate',
                'iam.oauth_client.revoke',
                'iam.oauth_client.destroy',
                'iam.oauth_client.restore',
                'iam.session.index',
                'iam.session.show',
                'iam.session.destroy',
                'iam.user.index',
                'iam.user.show',
                'iam.user.activate',
                'iam.user.deactivate',
                'iam.user.lock',
                'iam.user.unlock',
                'iam.audit_event.index',
                'iam.security_event.index',
            ],
            'academic_admin' => [
                'iam.auth.logout',
                'iam.oauth.tokens.revoke',
                'feeder.sync.view',
                'feeder.sync.execute',
                'feeder.sync.apply',
                ...$this->surveyOperatorPermissionCodes(),
            ],
            'faculty_operator' => [
                'iam.auth.logout',
                'iam.oauth.tokens.revoke',
            ],
            'study_program_operator' => [
                'iam.auth.logout',
                'iam.oauth.tokens.revoke',
            ],
            'lecturer' => [
                'iam.auth.logout',
                'iam.oauth.tokens.revoke',
                'survey.my_surveys.index',
                'survey.my_surveys.start',
                'lecturer.me.context.show',
                'lecturer.me.profile.show',
                'lecturer.me.calendar.index',
                'lecturer.me.teaching_history.index',
                'lecturer.me.academic_workload.show',
                'lecturer.me.academic_courses.index',
                'lecturer.me.academic_rps.index',
                'lecturer.me.academic_rps.manage',
                'lecturer.me.academic_rps.submit',
                'lecturer.me.academic_history.index',
                'lecturer.me.advisory_chat.resolve',
                'lecturer.me.class_forums.index',
                'lecturer.me.class_forums.create',
                'lecturer.me.advisory_study_plans.index',
                'lecturer.me.advisory_study_plans.review',
                'chat.conversations.view',
                'chat.messages.send',
                'chat.messages.delete_own',
                'lms.instructor.dashboard',
                'lms.instructor.grading_queue',
                'lms.instructor.gradebook',
                'lms.instructor.monitoring',
                'lms.instructor.exceptions',
                'lms.me.courses.index',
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
                'lms.learning.course_content.index',
                'lms.learning.course_content.show',
                'lms.learning.course_content.store',
                'lms.learning.course_content.update',
                'lms.learning.course_content.destroy',
                'lms.learning.course_content.published',
                'lms.learning.course_content.archived',
                'lms.learning.announcement.index',
                'lms.learning.announcement.show',
                'lms.learning.announcement.store',
                'lms.learning.announcement.update',
                'lms.learning.announcement.destroy',
                'lms.learning.announcement.publish',
                'lms.learning.announcement.unpublish',
                'lms.learning.discussion.index',
                'lms.learning.discussion.show',
                'lms.learning.discussion.store',
                'lms.learning.discussion.update',
                'lms.learning.discussion.destroy',
                'lms.learning.course_member.index',
                'lms.assessment.quiz.index',
                'lms.assessment.quiz.show',
                'lms.assessment.quiz.store',
                'lms.assessment.quiz.update',
                'lms.assessment.quiz.destroy',
                'lms.assessment.quiz.question.assign',
                'lms.assessment.quiz.question.unassign',
                'lms.assessment.quiz_attempt.index',
                'lms.assessment.quiz_attempt.show',
                'lms.assessment.quiz-attempts.answer.grade',
                'lms.assessment.quiz-attempt.graded',
                'lms.assessment.question.index',
                'lms.assessment.question.show',
                'lms.assessment.question.store',
                'lms.assessment.question.update',
                'lms.assessment.question.destroy',
                'lms.assessment.question.published',
                'lms.assessment.question.archived',
                'lms.assessment.question.bulk_status',
                'lms.assessment.question.import',
                'lms.assessment.question.export',
                'lms.learning.assignment.index',
                'lms.learning.assignment.show',
                'lms.learning.assignment.store',
                'lms.learning.assignment.update',
                'lms.learning.assignment.destroy',
                'lms.assessment.submission.index',
                'lms.assessment.submission.show',
                'lms.assessment.submission.graded',
                'lms.assessment.submission.resubmission-required',
                'lms.assessment.grade.update',
                'lms.analytics.dashboard_kpi',
                'lms.analytics.activity_engagement',
                'lms.analytics.learner_risk',
                'lms.analytics.grade_distribution',
                'lms.analytics.outcome_achievement',
                'lms.analytics.quiz_performance',
                'lms.analytics.submission_performance',
                'lms.monitoring.activity_progress',
                'lms.monitoring.completion',
                'lms.monitoring.outcome_results',
            ],
            'employee' => [
                'iam.auth.logout',
                'iam.oauth.tokens.revoke',
            ],
            'external_app' => [],
        ];
    }

    private function superAdminRoleCode(): string
    {
        return strtolower(trim((string) config('iam.super_admin.role_code', 'super_admin')));
    }

    /** @return array<int, string> */
    private function surveyOperatorPermissionCodes(): array
    {
        return collect(Route::getRoutes())
            ->filter(fn ($route): bool => str_starts_with($route->uri(), 'api/survey/')
                && ! str_starts_with($route->uri(), 'api/survey/public/')
                && ! str_starts_with($route->uri(), 'api/survey/me/'))
            ->flatMap(fn ($route): array => $route->gatherMiddleware())
            ->filter(fn (mixed $middleware): bool => is_string($middleware) && str_starts_with($middleware, 'permission:survey.'))
            ->map(fn (string $middleware): string => substr($middleware, strlen('permission:')))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<string, array<int, string>>  $rolePermissionMap
     * @return array<int, string>
     */
    private function allPermissionCodes(array $rolePermissionMap): array
    {
        $codes = [];

        foreach ($rolePermissionMap as $permissionCodes) {
            foreach ($permissionCodes as $permissionCode) {
                $codes[] = $permissionCode;
            }
        }

        return array_values(array_unique($codes));
    }

    /**
     * @param  array<int, string>  $permissionCodes
     * @param  array<string, string>  $permissionIdsByCode
     * @return array<int, string>
     */
    private function resolvePermissionIds(array $permissionCodes, array $permissionIdsByCode): array
    {
        $permissionIds = [];

        foreach ($permissionCodes as $permissionCode) {
            if (! isset($permissionIdsByCode[$permissionCode])) {
                continue;
            }

            $permissionIds[] = $permissionIdsByCode[$permissionCode];
        }

        return array_values(array_unique($permissionIds));
    }

    /**
     * @param  array<int, string>  $permissionIds
     */
    private function syncRolePermissions(string $roleId, array $permissionIds): void
    {
        $query = IamRolePermissions::query()->where('id_iam_roles', $roleId);

        if ($permissionIds === []) {
            $query->delete();

            return;
        }

        $query->whereNotIn('id_iam_permissions', $permissionIds)->delete();

        foreach (array_values(array_unique($permissionIds)) as $permissionId) {
            IamRolePermissions::query()->firstOrCreate([
                'id_iam_roles' => $roleId,
                'id_iam_permissions' => $permissionId,
            ]);
        }
    }
}
