<?php

namespace Tests\Feature\Modules\LMS;

use App\Modules\LMS\Application\Queries\Assessment\GetCourseQuizWorkspaceQuery;
use App\Modules\LMS\Presentation\Http\Controllers\Assessment\QuizWorkspaceController;
use App\Modules\LMS\Presentation\Http\Requests\Assessment\BatchGradeQuizAnswersRequest;
use App\Modules\LMS\Presentation\Http\Requests\Assessment\FinalizeQuizAttemptRequest;
use App\Modules\LMS\Presentation\Http\Requests\Assessment\StoreCourseQuizWorkspaceRequest;
use App\Modules\LMS\Presentation\Http\Requests\Assessment\UpdateCourseQuizWorkspaceRequest;
use Illuminate\Support\Facades\Route;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

final class LmsQuizWorkspaceContractTest extends TestCase
{
    public function test_grade_item_sequence_does_not_lock_an_aggregate_query(): void
    {
        $action = file_get_contents(base_path('app/Modules/LMS/Application/Actions/Assessment/ManageCourseQuizWorkspaceAction.php'));
        $service = file_get_contents(base_path('app/Modules/LMS/Application/Services/Assessment/LmsGradeItemSequenceService.php'));

        self::assertIsString($action);
        self::assertIsString($service);
        self::assertStringNotContainsString("->lockForUpdate()\n                        ->max('sequence')", $action);
        self::assertStringContainsString('$this->gradeItemSequence->next($offeringId)', $action);
        self::assertStringContainsString("DB::table('lms_course_offering')", $service);
        self::assertStringContainsString('->lockForUpdate()', $service);
        self::assertStringContainsString("->orderByDesc('sequence')", $service);
        self::assertStringContainsString("->value('sequence')", $service);
        self::assertStringNotContainsString("->max('sequence')", $service);
    }

    public function test_quiz_workspace_routes_are_authenticated_and_permission_protected(): void
    {
        $uris = [
            'api/lms/assessment/course-offering/{courseOfferingId}/quizzes',
            'api/lms/assessment/quiz/{quizId}/workspace',
            'api/lms/assessment/quiz/{quizId}/attempts',
            'api/lms/assessment/quiz/{quizId}/answers/batch-grade',
            'api/lms/assessment/quiz/{quizId}/analytics',
            'api/lms/assessment/quiz/{quizId}/publish-readiness',
            'api/lms/assessment/quiz/{quizId}/publish',
            'api/lms/assessment/quiz/{quizId}/unpublish',
            'api/lms/assessment/quiz/{quizId}/participants',
            'api/lms/assessment/quiz-attempt/{attemptId}/workspace',
            'api/lms/assessment/quiz-attempt/{attemptId}/workspace/finalize',
        ];

        foreach ($uris as $uri) {
            $routes = collect(Route::getRoutes()->getRoutes())->filter(
                static fn ($route): bool => $route->uri() === $uri,
            );
            self::assertNotEmpty($routes, "Route {$uri} tidak ditemukan.");
            foreach ($routes as $route) {
                self::assertContains('auth:api', $route->gatherMiddleware());
                self::assertNotEmpty(array_filter(
                    $route->gatherMiddleware(),
                    static fn (string $middleware): bool => str_starts_with($middleware, 'permission:'),
                ));
            }
        }
    }

    public function test_create_and_update_contract_cover_activity_quiz_and_behavior_settings(): void
    {
        $store = (new StoreCourseQuizWorkspaceRequest)->rules();
        $update = (new UpdateCourseQuizWorkspaceRequest)->rules();

        foreach ([
            'id_lms_section', 'title', 'available_from', 'due_at', 'available_until',
            'completion_rule', 'minimum_score', 'duration_minutes', 'max_attempts',
            'question_order', 'result_visibility', 'shuffle_questions',
            'shuffle_options', 'show_correct_answer', 'auto_submit_on_expire',
            'show_score', 'show_explanation', 'show_progress',
            'allow_backtracking', 'confirm_before_submit',
        ] as $field) {
            self::assertArrayHasKey($field, $store);
            self::assertArrayHasKey($field, $update);
        }

        self::assertContains('required', $store['title']);
        self::assertNotContains('required', $update['title']);
    }

    public function test_quiz_completion_rule_normalizes_pass_to_persisted_score_rule(): void
    {
        $request = StoreCourseQuizWorkspaceRequest::create('/', 'POST', ['completion_rule' => 'pass']);
        $prepare = new ReflectionMethod(StoreCourseQuizWorkspaceRequest::class, 'prepareForValidation');
        $prepare->invoke($request);

        self::assertSame('score', $request->input('completion_rule'));
        self::assertContains('in:view,submit,score,manual', $request->rules()['completion_rule']);
    }

    public function test_grading_contracts_are_bounded_and_explicit(): void
    {
        $batch = (new BatchGradeQuizAnswersRequest)->rules();
        $finalize = (new FinalizeQuizAttemptRequest)->rules();

        self::assertArrayHasKey('items.*.id_lms_quiz_answer', $batch);
        self::assertArrayHasKey('items.*.score', $batch);
        self::assertArrayHasKey('final_score', $finalize);
        self::assertArrayHasKey('feedback', $finalize);
        self::assertArrayHasKey('publish_grade', $finalize);
    }

    public function test_quiz_workspace_controller_remains_thin(): void
    {
        $source = file_get_contents((new ReflectionClass(QuizWorkspaceController::class))->getFileName());
        self::assertIsString($source);
        self::assertStringNotContainsString('DB::', $source);
        self::assertStringNotContainsString('::query()', $source);
        self::assertStringContainsString('GetCourseQuizWorkspaceQuery', $source);
        self::assertStringContainsString('ManageCourseQuizWorkspaceAction', $source);
    }

    public function test_attempt_review_contract_includes_question_options_and_normalizes_selected_ids(): void
    {
        $source = file_get_contents((new ReflectionClass(GetCourseQuizWorkspaceQuery::class))->getFileName());

        self::assertIsString($source);
        self::assertStringContainsString("'options' =>", $source);
        self::assertStringContainsString("'selected_options' => \$selectedIds", $source);
        self::assertStringContainsString('avg(least(answer.score, qq.score))', $source);
        self::assertStringContainsString("'is_correct' => (bool) \$option->is_correct", $source);
    }

    public function test_published_quiz_uses_an_immutable_question_snapshot(): void
    {
        $publish = file_get_contents(base_path('app/Modules/LMS/Application/Actions/Assessment/ManageCourseQuizWorkspaceAction.php'));
        $start = file_get_contents(base_path('app/Modules/LMS/Application/Actions/Workflow/StartLearnerWorkAction.php'));
        $answer = file_get_contents(base_path('app/Modules/LMS/Application/Actions/Workflow/SaveQuizAnswerAction.php'));
        $migration = file_get_contents(base_path('app/Modules/LMS/Infrastructure/Migrations/2026_07_29_000000_add_lms_quiz_version_snapshots.php'));

        self::assertIsString($publish);
        self::assertIsString($start);
        self::assertIsString($answer);
        self::assertIsString($migration);
        self::assertStringContainsString("DB::table('lms_quiz_version')->insertGetId", $publish);
        self::assertStringContainsString('Quiz published tidak dapat diubah', $publish);
        self::assertStringContainsString("'id_lms_quiz_version' => \$versionId", $start);
        self::assertStringContainsString("DB::table('lms_quiz_question_snapshot')", $answer);
        self::assertStringContainsString('backfillPublishedQuizVersions', $migration);
    }
}
