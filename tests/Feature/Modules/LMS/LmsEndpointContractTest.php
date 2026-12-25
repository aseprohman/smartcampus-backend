<?php

namespace Tests\Feature\Modules\LMS;

use App\Modules\LMS\Application\Actions\Learning\UpdateLmsSectionAction;
use App\Modules\LMS\Application\Actions\Workflow\SyncLmsCourseParticipantsAction;
use App\Modules\LMS\Application\Actions\Workflow\SyncLmsCourseRpsAction;
use App\Modules\LMS\Application\Queries\Analytics\GetVwLmsDashboardKpiReadModelQuery;
use App\Modules\LMS\Application\Queries\Instructor\GetInstructorDashboardQuery;
use App\Modules\LMS\Application\Queries\Instructor\GetInstructorExceptionsQuery;
use App\Modules\LMS\Application\Queries\Instructor\GetInstructorGradebookQuery;
use App\Modules\LMS\Application\Queries\Instructor\GetInstructorGradingQueueQuery;
use App\Modules\LMS\Application\Queries\Instructor\GetInstructorMonitoringQuery;
use App\Modules\LMS\Application\Queries\Learning\GetLmsCourseWorkspaceQuery;
use App\Modules\LMS\Application\Services\Assessment\LmsQuestionTransferService;
use App\Modules\LMS\Infrastructure\Eloquent\Assessment\LmsQuiz;
use App\Modules\LMS\Infrastructure\Eloquent\Learning\LmsActivity;
use App\Modules\LMS\Infrastructure\Eloquent\Learning\LmsCourseOffering;
use App\Modules\LMS\Infrastructure\Eloquent\Learning\LmsSection;
use App\Modules\LMS\Presentation\Http\Controllers\Analytics\DashboardController;
use App\Modules\LMS\Presentation\Http\Controllers\Workflow\AggregateController;
use App\Modules\LMS\Presentation\Http\Requests\Learning\UpdateSectionRequest;
use App\Modules\LMS\Presentation\Http\Requests\Workflow\BulkAssignQuizQuestionsRequest;
use App\Modules\LMS\Presentation\Http\Resources\Assessment\LmsQuizResource;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use ReflectionClass;
use Tests\TestCase;

final class LmsEndpointContractTest extends TestCase
{
    public function test_lms_exposes_crud_workflow_self_service_monitoring_and_analytics_routes(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route): bool => str_starts_with($route->uri(), 'api/lms/'));

        self::assertGreaterThanOrEqual(170, $routes->count());

        foreach ([
            'api/lms/learning/course',
            'api/lms/learning/activity',
            'api/lms/assessment/quiz',
            'api/lms/outcome/framework',
            'api/lms/certification/template',
            'api/lms/me/courses',
            'api/lms/instructor/dashboard',
            'api/lms/instructor/grading-queue',
            'api/lms/instructor/gradebook',
            'api/lms/instructor/monitoring',
            'api/lms/instructor/course-offerings/{offeringId}/participants/{memberId}/timeline',
            'api/lms/instructor/exceptions',
            'api/lms/lecturer/classes',
            'api/lms/lecturer/dashboard',
            'api/lms/lecturer/grading-queue',
            'api/lms/lecturer/calendar',
            'api/lms/learning/course-offering/{offeringId}/participants',
            'api/lms/me/progress',
            'api/lms/me/course-offerings/{courseOfferingId}/enroll',
            'api/lms/learning/course-offering/{courseOfferingId}/workspace',
            'api/lms/learning/course-offering/{courseOfferingId}/sync-rps',
            'api/lms/learning/course-offering/{courseOfferingId}/sync-rps/preview',
            'api/lms/learning/course-offering/{courseOfferingId}/sync-participants',
            'api/lms/learning/course-offering/{courseOfferingId}/sync-participants/preview',
            'api/lms/monitoring/completion',
            'api/lms/analytics/dashboard-kpi',
            'api/lms/analytics/learner-risk',
        ] as $uri) {
            self::assertTrue($routes->contains(fn ($route): bool => $route->uri() === $uri), "Missing LMS route [{$uri}].");
        }
    }

    public function test_section_publish_workflow_resolves_to_the_section_toggle_resource(): void
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($route): bool => $route->uri() === 'api/lms/learning/section/{entityId}/publish');

        self::assertNotNull($route);
        self::assertSame('section', $route->defaults['resource'] ?? null);
        self::assertTrue($route->defaults['enabled'] ?? false);
    }

    public function test_aggregate_controller_matches_route_parameter_order(): void
    {
        $toggle = new ReflectionClass(AggregateController::class)->getMethod('toggle');
        self::assertSame(['entityId', 'resource', 'enabled'], array_map(
            static fn ($parameter): string => $parameter->getName(),
            array_slice($toggle->getParameters(), 0, 3),
        ));

        $replace = new ReflectionClass(AggregateController::class)->getMethod('replace');
        self::assertSame(['entityId', 'relation'], array_map(
            static fn ($parameter): string => $parameter->getName(),
            array_slice($replace->getParameters(), 0, 2),
        ));
    }

    public function test_section_update_does_not_accept_sequence_changes(): void
    {
        self::assertArrayNotHasKey('sequence', (new UpdateSectionRequest)->rules());

        $source = file_get_contents((new ReflectionClass(UpdateLmsSectionAction::class))->getFileName());
        self::assertIsString($source);
        self::assertStringContainsString("unset(\$attributes['sequence']);", $source);
    }

    public function test_every_lms_route_is_authenticated_and_permission_protected(): void
    {
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/lms/')) {
                continue;
            }
            $middleware = $route->gatherMiddleware();
            self::assertContains('auth:api', $middleware, $route->uri());
            self::assertNotEmpty(array_filter($middleware, static fn (string $item): bool => str_starts_with($item, 'permission:')), $route->uri());
            self::assertEmpty(array_filter($middleware, static fn (string $item): bool => str_starts_with($item, 'permission:') && str_contains($item, '..')), $route->uri());
        }
    }

    public function test_course_workspace_query_is_scoped_to_active_teaching_membership(): void
    {
        $reflection = new ReflectionClass(GetLmsCourseWorkspaceQuery::class);
        $sourcePath = $reflection->getFileName();

        self::assertIsString($sourcePath);
        $source = file_get_contents($sourcePath);

        self::assertIsString($source);
        self::assertStringContainsString("->whereHas('lmsCourseMember'", $source);
        self::assertStringContainsString("['owner', 'instructor', 'assistant']", $source);
        self::assertStringContainsString("->where('status', 'active')", $source);
    }

    public function test_instructor_projections_are_scoped_to_active_teaching_membership(): void
    {
        foreach ([
            GetInstructorDashboardQuery::class,
            GetInstructorGradingQueueQuery::class,
            GetInstructorGradebookQuery::class,
            GetInstructorMonitoringQuery::class,
            GetInstructorExceptionsQuery::class,
        ] as $queryClass) {
            $sourcePath = (new ReflectionClass($queryClass))->getFileName();
            self::assertIsString($sourcePath);
            $source = file_get_contents($sourcePath);
            self::assertIsString($source);
            self::assertTrue(
                str_contains($source, "['owner', 'instructor', 'assistant']")
                || str_contains($source, '$this->teachingAccess->authorize('),
                $queryClass.' does not enforce teaching scope.',
            );
            if (! str_contains($source, '$this->teachingAccess->authorize(')) {
                self::assertStringContainsString("status', 'active'", $source);
            }
        }
    }

    public function test_analytics_queries_apply_instructor_offering_scope(): void
    {
        $sourcePath = (new ReflectionClass(GetVwLmsDashboardKpiReadModelQuery::class))->getFileName();
        self::assertIsString($sourcePath);
        $source = file_get_contents($sourcePath);
        self::assertIsString($source);
        self::assertStringContainsString('scopeOfferingQuery($query, $actorUid)', $source);

        $controllerPath = (new ReflectionClass(DashboardController::class))->getFileName();
        self::assertIsString($controllerPath);
        $controllerSource = file_get_contents($controllerPath);
        self::assertIsString($controllerSource);
        self::assertSame(9, substr_count($controllerSource, '$request->user()?->getAuthIdentifier()'));
    }

    public function test_course_sync_actions_enforce_teaching_membership_and_use_academic_sources(): void
    {
        foreach ([
            SyncLmsCourseRpsAction::class => ['obe_rps_pertemuan', 'lms_content_activity'],
            SyncLmsCourseParticipantsAction::class => ['krs_mahasiswa_matkul', 'iam_users_mapping'],
        ] as $action => $expectedSources) {
            $sourcePath = (new ReflectionClass($action))->getFileName();
            self::assertIsString($sourcePath);
            $source = file_get_contents($sourcePath);
            self::assertIsString($source);
            self::assertStringContainsString('$this->teachingAccess->authorize(', $source);

            foreach ($expectedSources as $expectedSource) {
                self::assertStringContainsString($expectedSource, $source);
            }
        }
    }

    public function test_quiz_resource_exposes_course_offering_context_and_question_count(): void
    {
        $offering = new LmsCourseOffering([
            'code' => 'IF-BD-2A',
            'name' => 'Basis Data IF-2A',
        ]);
        $offering->id = 71;

        $section = new LmsSection(['id_lms_course_offering' => 71]);
        $section->setRelation('lmsCourseOffering', $offering);

        $activity = new LmsActivity([
            'id_lms_section' => 19,
            'title' => 'Quiz Normalisasi',
        ]);
        $activity->setRelation('lmsSection', $section);

        $quiz = new LmsQuiz(['id_lms_activity' => 31]);
        $quiz->id = 12;
        $quiz->setAttribute('questions_count', 4);
        $quiz->setRelation('lmsActivity', $activity);

        $payload = LmsQuizResource::make($quiz)->resolve(Request::create('/'));

        self::assertSame(4, $payload['question_count']);
        self::assertSame([
            'id' => 71,
            'code' => 'IF-BD-2A',
            'name' => 'Basis Data IF-2A',
        ], $payload['course_offering']);
    }

    public function test_question_import_preview_reports_optional_field_warnings(): void
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray([
            ['question_type', 'question_text', 'explanation', 'default_score', 'difficulty', 'option_a', 'option_b', 'correct_answers'],
            ['single_choice', 'Apa tujuan normalisasi database?', '', 2, '', 'Mengurangi redundansi data', 'Menambah jumlah tabel', 'A'],
        ]);

        $temporaryPath = tempnam(sys_get_temp_dir(), 'lms-question-preview-');
        self::assertIsString($temporaryPath);
        (new Xlsx($spreadsheet))->save($temporaryPath);

        try {
            $result = app(LmsQuestionTransferService::class)->preview(
                new UploadedFile($temporaryPath, 'questions.xlsx', null, null, true),
            );
        } finally {
            @unlink($temporaryPath);
        }

        self::assertSame(1, $result['valid']);
        self::assertSame(0, $result['invalid']);
        self::assertSame(1, $result['warning']);
        self::assertCount(1, $result['warnings']);
        self::assertArrayHasKey('difficulty', $result['warnings'][0]['warnings']);
        self::assertArrayHasKey('explanation', $result['warnings'][0]['warnings']);
    }

    public function test_bulk_quiz_question_assignment_accepts_start_or_end_position(): void
    {
        $rules = (new BulkAssignQuizQuestionsRequest)->rules();

        self::assertSame(
            ['sometimes', 'string', 'in:start,end'],
            $rules['position'],
        );
    }
}
