<?php

namespace Tests\Feature\Modules\LMS;

use App\Modules\LMS\Application\Actions\Workflow\StartLearnerWorkAction;
use App\Modules\LMS\Application\Actions\Workflow\TransitionLmsWorkflowAction;
use App\Modules\LMS\Application\Queries\Learning\GetCourseAssignmentWorkspaceQuery;
use App\Modules\LMS\Presentation\Http\Controllers\Learning\AssignmentWorkspaceController;
use App\Modules\LMS\Presentation\Http\Requests\Assessment\BatchGradeAssignmentSubmissionsRequest;
use App\Modules\LMS\Presentation\Http\Requests\Assessment\GradeAssignmentSubmissionRequest;
use App\Modules\LMS\Presentation\Http\Requests\Assessment\RequestAssignmentResubmissionRequest;
use App\Modules\LMS\Presentation\Http\Requests\Learning\AssignmentWorkspaceRequest;
use Illuminate\Support\Facades\Route;
use ReflectionClass;
use Tests\TestCase;

final class LmsAssignmentWorkspaceContractTest extends TestCase
{
    public function test_workspace_routes_are_authenticated_and_permission_protected(): void
    {
        foreach ([
            'api/lms/learning/course-offering/{courseOfferingId}/assignments',
            'api/lms/learning/course-offering/{courseOfferingId}/assignments/participants',
            'api/lms/learning/assignment/{assignmentId}/workspace',
            'api/lms/learning/assignment/{assignmentId}/submissions',
            'api/lms/learning/assignment/{assignmentId}/submissions/batch-grade',
            'api/lms/learning/assignment/{assignmentId}/analytics',
            'api/lms/learning/assignment/{assignmentId}/export',
            'api/lms/learning/assignment/{assignmentId}/publish-readiness',
            'api/lms/learning/assignment/{assignmentId}/publish',
            'api/lms/learning/assignment/{assignmentId}/unpublish',
            'api/lms/learning/assignment/{assignmentId}/reference-files',
            'api/lms/assessment/submission/{submissionId}/workspace',
            'api/lms/assessment/submission/{submissionId}/workspace/grade-draft',
            'api/lms/assessment/submission/{submissionId}/workspace/finalize',
            'api/lms/assessment/submission/{submissionId}/workspace/request-resubmission',
            'api/lms/assessment/submission/{submissionId}/workspace/reset-attempt',
            'api/lms/assessment/submission/{submissionId}/workspace/feedback-files',
            'api/lms/learning/assignment/rubric-templates',
        ] as $uri) {
            $routes = collect(Route::getRoutes()->getRoutes())->filter(static fn ($route): bool => $route->uri() === $uri);
            self::assertNotEmpty($routes, "Route {$uri} tidak ditemukan.");
            foreach ($routes as $route) {
                self::assertContains('auth:api', $route->gatherMiddleware());
                self::assertNotEmpty(array_filter($route->gatherMiddleware(), static fn (string $middleware): bool => str_starts_with($middleware, 'permission:')));
            }
        }
    }

    public function test_workspace_request_covers_assignment_grade_file_outcome_and_rubric_contract(): void
    {
        $rules = (new AssignmentWorkspaceRequest)->rules();
        foreach (['id_lms_section', 'title', 'due_at', 'assignment_mode', 'submission_type', 'late_grace_minutes', 'similarity_threshold_percent', 'maximum_score', 'grade_item_code', 'grade_item_is_final', 'outcomes', 'files', 'rubric.criteria', 'rubric_template_id', 'groups', 'setup_step', 'reset_attempt_allowed'] as $field) {
            self::assertArrayHasKey($field, $rules);
        }
        self::assertContains('after:available_from', $rules['due_at']);
        self::assertContains('after:due_at', $rules['available_until']);
        self::assertArrayHasKey('rubric_scores.*.criterion_id', (new GradeAssignmentSubmissionRequest)->rules());
        self::assertArrayHasKey('grades.*.submission_id', (new BatchGradeAssignmentSubmissionsRequest)->rules());
        self::assertArrayHasKey('new_due_at', (new RequestAssignmentResubmissionRequest)->rules());
    }

    public function test_controller_remains_thin(): void
    {
        $source = file_get_contents((new ReflectionClass(AssignmentWorkspaceController::class))->getFileName());
        self::assertIsString($source);
        self::assertStringNotContainsString('DB::', $source);
        self::assertStringNotContainsString('::query()', $source);
    }

    public function test_assignment_workspace_counts_active_participant_members(): void
    {
        $source = file_get_contents((new ReflectionClass(GetCourseAssignmentWorkspaceQuery::class))->getFileName());

        self::assertIsString($source);
        self::assertStringContainsString("member.member_role = 'participant'", $source);
        self::assertStringNotContainsString("member.member_role = 'student'", $source);
    }

    public function test_assignment_workspace_includes_non_submitters_and_publish_readiness(): void
    {
        $source = file_get_contents((new ReflectionClass(GetCourseAssignmentWorkspaceQuery::class))->getFileName());

        self::assertIsString($source);
        self::assertStringContainsString("coalesce(submission.status::text, 'not_submitted')", $source);
        self::assertStringContainsString('publishReadiness', $source);
        self::assertStringContainsString('lms_submission_feedback_file', $source);
    }

    public function test_assignment_submission_lifecycle_enforces_group_and_submission_requirements(): void
    {
        $start = file_get_contents((new ReflectionClass(StartLearnerWorkAction::class))->getFileName());
        $transition = file_get_contents((new ReflectionClass(TransitionLmsWorkflowAction::class))->getFileName());

        self::assertIsString($start);
        self::assertIsString($transition);
        self::assertStringContainsString('lms_assignment_group_member', $start);
        self::assertStringContainsString('one_submission_per_group', $start);
        self::assertStringContainsString('pg_advisory_xact_lock', $start);
        self::assertStringContainsString('id_lms_assignment_group', $transition);
        self::assertStringContainsString('Data LMS bukan milik kelompok pengguna', $transition);
        self::assertStringContainsString('require_originality_confirmation', $transition);
        self::assertStringContainsString('allow_late_submission', $transition);
        self::assertStringContainsString('lms_submission_file', $transition);
    }

    public function test_assignment_management_migration_covers_required_relations(): void
    {
        $path = dirname(__DIR__, 4).'/app/Modules/LMS/Infrastructure/Migrations/2026_07_24_180000_complete_lms_assignment_management.php';
        $source = file_get_contents($path);

        self::assertIsString($source);
        foreach ([
            'lms_submission_file',
            'lms_assignment_group',
            'lms_assignment_group_member',
            'lms_submission_feedback_file',
            'lms_rubric_template',
            'lms_submission_attempt_event',
            'lms_assignment_export',
        ] as $table) {
            self::assertStringContainsString($table, $source);
        }
    }
}
