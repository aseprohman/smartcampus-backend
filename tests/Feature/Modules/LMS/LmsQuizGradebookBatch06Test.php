<?php

namespace Tests\Feature\Modules\LMS;

use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Presentation\Http\Middleware\EnsurePermission;
use App\Modules\LMS\Application\Actions\Assessment\CreateLmsGradeItemAction;
use App\Modules\LMS\Application\Actions\Assessment\CreateQuizAggregateAction;
use App\Modules\LMS\Application\Actions\Assessment\ManageCourseQuizWorkspaceAction;
use App\Modules\LMS\Application\Actions\Assessment\UpdateLmsGradeItemAction;
use App\Modules\LMS\Application\Actions\Assessment\UpdateQuizAggregateAction;
use App\Modules\LMS\Application\Actions\Workflow\BatchGradeAction;
use App\Modules\LMS\Application\Actions\Workflow\ManageLmsAggregateAction;
use App\Modules\LMS\Application\Actions\Workflow\SaveQuizAnswerAction;
use App\Modules\LMS\Application\Actions\Workflow\StartLearnerWorkAction;
use App\Modules\LMS\Application\Actions\Workflow\TransitionLmsWorkflowAction;
use App\Modules\LMS\Application\DTO\Assessment\CreateGradeItemData;
use App\Modules\LMS\Application\DTO\Assessment\UpdateGradeItemData;
use App\Modules\LMS\Application\Queries\Assessment\GetCourseQuizWorkspaceQuery;
use App\Modules\LMS\Application\Queries\Instructor\GetInstructorGradebookQuery;
use App\Modules\LMS\Presentation\Http\Resources\Assessment\QuizAggregateResource;
use App\Modules\LMS\Presentation\Http\Resources\Assessment\QuizAttemptSummaryResource;
use App\Modules\LMS\Presentation\Http\Resources\Assessment\QuizGradingWorkspaceResource;
use App\Modules\LMS\Presentation\Http\Resources\Instructor\InstructorGradebookResource;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

final class LmsQuizGradebookBatch06Test extends TestCase
{
    use DatabaseTransactions;

    public function test_batch_06_routes_are_permission_protected_and_use_existing_contracts(): void
    {
        $contracts = [
            ['api/lms/learning/sections/{sectionId}/quiz', 'lms.assessment.quiz.store', 'QuizAggregateResource'],
            ['api/lms/assessment/quiz/{quizId}/builder', 'lms.assessment.quiz.show', 'QuizAggregateResource'],
            ['api/lms/assessment/quiz/{quizId}/aggregate', 'lms.assessment.quiz.update', 'QuizAggregateResource'],
            ['api/lms/assessment/quizzes/{quizId}/attempt-summary', 'lms.assessment.quiz_attempt.index', 'QuizAttemptSummaryResource'],
            ['api/lms/assessment/quiz-attempts/{attemptId}/grading-workspace', 'lms.assessment.quiz_attempt.show', 'QuizGradingWorkspaceResource'],
            ['api/lms/assessment/course-offerings/{offeringId}/gradebook', 'lms.instructor.gradebook', 'InstructorGradebookResource'],
        ];

        foreach ($contracts as [$uri, $permission, $resource]) {
            $route = collect(Route::getRoutes()->getRoutes())->first(static fn ($route): bool => $route->uri() === $uri);
            self::assertNotNull($route, "Route {$uri} tidak ditemukan.");
            self::assertContains('auth:api', $route->gatherMiddleware());
            self::assertContains('permission:'.$permission, $route->gatherMiddleware());
            self::assertSame($resource, class_basename((string) $route->defaults['openapi_resource']));
        }

        $document = json_decode((string) file_get_contents(storage_path('api-docs/LMS.openapi.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($contracts as [$uri, $permission, $resource]) {
            $path = '/'.str_replace('api/lms/', 'api/lms/', $uri);
            $operation = collect($document['paths'][$path])->first(static fn (array $candidate): bool => ($candidate['x-permission'] ?? null) === $permission);
            self::assertIsArray($operation, "OpenAPI operation {$path} tidak ditemukan.");
            self::assertArrayHasKey($resource, $document['components']['schemas']);
            self::assertArrayHasKey('403', $operation['responses']);
        }
    }

    public function test_aggregate_and_snapshot_implementation_is_transactional_and_version_isolated(): void
    {
        $create = file_get_contents((new \ReflectionClass(CreateQuizAggregateAction::class))->getFileName());
        $update = file_get_contents((new \ReflectionClass(UpdateQuizAggregateAction::class))->getFileName());
        $manage = file_get_contents((new \ReflectionClass(ManageCourseQuizWorkspaceAction::class))->getFileName());

        self::assertStringContainsString('ManageCourseQuizWorkspaceAction', $create);
        self::assertStringContainsString('ManageCourseQuizWorkspaceAction', $update);
        self::assertStringContainsString("DB::table('lms_quiz_question')->where", $manage);
        self::assertStringContainsString("DB::table('lms_activity_outcome')", $manage);
        self::assertStringContainsString("DB::table('lms_quiz_version')->insertGetId", $manage);
        self::assertStringContainsString("DB::table('lms_quiz_question_snapshot')->insertGetId", $manage);
        self::assertStringNotContainsString('sudah memiliki attempt tidak dapat dikembalikan ke draft', $manage);
        self::assertStringContainsString('Max attempts tidak boleh lebih kecil', $manage);
        self::assertStringContainsString('Total bobot grade item', $manage);
    }

    public function test_builder_grading_and_gradebook_have_stable_required_keys(): void
    {
        $quizQuery = file_get_contents((new \ReflectionClass(GetCourseQuizWorkspaceQuery::class))->getFileName());
        $gradebook = file_get_contents((new \ReflectionClass(GetInstructorGradebookQuery::class))->getFileName());

        foreach (['question_summary', 'total_score', 'grade_item', 'outcomes', 'current_version', 'publication_readiness'] as $key) {
            self::assertStringContainsString("'{$key}' =>", $quizQuery);
        }
        self::assertStringContainsString("'question.id as snapshot_question_id'", $quizQuery);
        foreach (['manual_grading_status', 'grading_mode', 'maximum_score', 'version'] as $key) {
            self::assertStringContainsString("'{$key}' =>", $quizQuery);
        }
        foreach (['course_member_id', 'nim', 'nama', 'grades', 'final_score', 'total_weight', 'unpublished_item_count', 'ungraded_cell_count'] as $key) {
            self::assertStringContainsString("'{$key}' =>", $gradebook);
        }

        foreach ([
            QuizAggregateResource::openApiSchema(),
            QuizAttemptSummaryResource::openApiSchema(),
            QuizGradingWorkspaceResource::openApiSchema(),
            InstructorGradebookResource::openApiSchema(),
        ] as $schema) {
            self::assertSame('object', $schema['type']);
            self::assertFalse($schema['additionalProperties']);
            self::assertNotEmpty($schema['required']);
        }
    }

    public function test_database_migration_rejects_unbound_historical_rows_before_not_null(): void
    {
        $migration = file_get_contents(base_path('app/Modules/LMS/Infrastructure/Migrations/2026_08_13_100000_enforce_quiz_snapshot_bindings.php'));

        self::assertStringContainsString("whereNull('id_lms_quiz_version')->exists()", $migration);
        self::assertStringContainsString("whereNull('id_lms_quiz_question_snapshot')->exists()", $migration);
        self::assertStringContainsString('ALTER COLUMN id_lms_quiz_version SET NOT NULL', $migration);
        self::assertStringContainsString('ALTER COLUMN id_lms_quiz_question_snapshot SET NOT NULL', $migration);
    }

    public function test_grade_lifecycle_enforces_item_member_offering_scope(): void
    {
        $transition = file_get_contents((new \ReflectionClass(TransitionLmsWorkflowAction::class))->getFileName());
        $aggregate = file_get_contents((new \ReflectionClass(ManageLmsAggregateAction::class))->getFileName());

        self::assertStringContainsString("in_array(\$resource, ['grade', 'quiz-attempt', 'submission']", $transition);
        self::assertStringContainsString('item_offering_id', $transition);
        self::assertStringContainsString('member_offering_id', $transition);
        self::assertStringContainsString("'grade-item' => DB::table('lms_grade_item')", $aggregate);
    }

    public function test_publish_v2_keeps_v1_attempt_bound_to_immutable_snapshot(): void
    {
        $actors = IamUsers::query()->where('status', 'active')->whereNull('deleted_at')->where('is_system', false)
            ->whereDoesntHave('roles', static fn ($roles) => $roles->whereIn('code', ['super_admin', 'academic_admin', 'operator', 'faculty_operator', 'study_program_operator']))
            ->orderBy('id')->limit(2)->get();
        if ($actors->count() < 2) {
            self::markTestSkipped('Dua IAM actor non-privileged diperlukan untuk fixture quiz Batch 06.');
        }
        [$lecturer, $participant] = $actors->all();
        $suffix = Str::lower(Str::random(8));
        $courseId = DB::table('lms_course')->insertGetId(['code' => 'QZ-'.$suffix, 'name' => 'Quiz '.$suffix, 'status' => 'published']);
        $offeringId = DB::table('lms_course_offering')->insertGetId(['id_lms_course' => $courseId, 'code' => 'QZ-O-'.$suffix, 'name' => 'Quiz Offering '.$suffix, 'status' => 'ongoing', 'delivery_mode' => 'offline']);
        DB::table('lms_course_member')->insert(['id_lms_course_offering' => $offeringId, 'id_iam_user' => $lecturer->id, 'member_role' => 'instructor', 'status' => 'active']);
        DB::table('lms_course_member')->insert(['id_lms_course_offering' => $offeringId, 'id_iam_user' => $participant->id, 'member_role' => 'participant', 'status' => 'active']);
        $sectionId = DB::table('lms_section')->insertGetId(['id_lms_course_offering' => $offeringId, 'title' => 'Quiz', 'sequence' => 1]);
        $questionId = DB::table('lms_question')->insertGetId(['question_type' => 'essay', 'question_text' => 'Version One', 'default_score' => 10, 'difficulty' => 'medium', 'status' => 'published', 'metadata' => '{}', 'created_by' => $lecturer->id, 'updated_by' => $lecturer->id]);

        $create = $this->app->make(CreateQuizAggregateAction::class);
        $aggregate = $create->execute($sectionId, ['title' => 'Versioned Quiz', 'max_attempts' => 3, 'maximum_score' => 100, 'weight_percent' => 25, 'questions' => [['id_lms_question' => $questionId, 'score' => 10]]], (string) $lecturer->getAuthIdentifier());
        $quizId = (int) $aggregate['quiz']['id'];
        $this->withoutMiddleware(EnsurePermission::class);
        $this->actingAs($participant, 'api')->getJson('/api/lms/assessment/quiz/'.$quizId.'/builder')->assertForbidden();
        $this->actingAs($lecturer, 'api')->getJson('/api/lms/assessment/quiz/'.$quizId.'/builder')
            ->assertOk()->assertJsonPath('data.quiz.id', $quizId);
        $gradebook = $this->app->make(GetInstructorGradebookQuery::class)->execute($offeringId, [], (string) $lecturer->getAuthIdentifier());
        self::assertSame(25.0, $gradebook['summary']['total_weight']);
        self::assertSame(1, $gradebook['summary']['ungraded_cell_count']);
        self::assertCount(1, $gradebook['grade_items']);
        self::assertSame('quiz', $gradebook['grade_items'][0]['source_type']);
        $manage = $this->app->make(ManageCourseQuizWorkspaceAction::class);
        $v1 = $manage->publish($quizId, true, (string) $lecturer->getAuthIdentifier());
        $start = $this->app->make(StartLearnerWorkAction::class);
        $attemptV1 = $start->execute('quiz', $quizId, (string) $participant->getAuthIdentifier());
        $sameAttempt = $start->execute('quiz', $quizId, (string) $participant->getAuthIdentifier());
        self::assertSame($attemptV1->getKey(), $sameAttempt->getKey());
        $gradingWorkspace = $this->app->make(GetCourseQuizWorkspaceQuery::class)->attemptReview((int) $attemptV1->getKey());
        self::assertSame('pending', $gradingWorkspace['manual_grading_status']);
        self::assertSame('manual', $gradingWorkspace['answers'][0]['grading_mode']);
        self::assertSame(10.0, $gradingWorkspace['maximum_score']);

        $answer = $this->app->make(SaveQuizAnswerAction::class)->execute(
            (int) $attemptV1->getKey(),
            ['id_lms_question' => $questionId, 'answer_text' => 'Jawaban V1'],
            false,
            (string) $participant->getAuthIdentifier(),
        );
        $this->app->make(TransitionLmsWorkflowAction::class)->execute(
            'quiz-attempt',
            (string) $attemptV1->getKey(),
            'submitted',
            [],
            (string) $participant->getAuthIdentifier(),
            true,
        );
        self::assertGreaterThanOrEqual(0, (int) $attemptV1->fresh()->duration_seconds);
        $manage->batchGradeAnswers($quizId, [[
            'id_lms_quiz_answer' => (int) $answer->getKey(),
            'score' => 8,
            'feedback' => 'Manual essay grading',
        ]], (string) $lecturer->getAuthIdentifier());
        $finalized = $manage->finalizeAttempt(
            (int) $attemptV1->getKey(),
            ['feedback' => 'Final', 'publish_grade' => false],
            (string) $lecturer->getAuthIdentifier(),
        );
        self::assertSame(80.0, (float) $finalized['attempt']['final_score']);
        self::assertSame('graded', $finalized['grade']['status']);
        $published = $this->app->make(BatchGradeAction::class)->execute([[
            'id' => (int) $finalized['grade']['id'],
            'status' => 'published',
        ]], (string) $lecturer->getAuthIdentifier());
        self::assertSame('published', $published[0]['status']);

        $manage->publish($quizId, false, (string) $lecturer->getAuthIdentifier());
        DB::table('lms_question')->where('id', $questionId)->update(['question_text' => 'Version Two']);
        $v2 = $manage->publish($quizId, true, (string) $lecturer->getAuthIdentifier());

        self::assertNotSame($v1['quiz_version_id'], $v2['quiz_version_id']);
        self::assertSame($v1['quiz_version_id'], (int) $attemptV1->id_lms_quiz_version);
        self::assertSame('Version One', DB::table('lms_quiz_question_snapshot')->where('id_lms_quiz_version', $attemptV1->id_lms_quiz_version)->value('question_text'));
        self::assertSame('Version Two', DB::table('lms_quiz_question_snapshot')->where('id_lms_quiz_version', $v2['quiz_version_id'])->value('question_text'));
    }

    public function test_quiz_aggregate_rolls_back_and_rejects_cross_offering_grading(): void
    {
        $lecturer = IamUsers::query()->where('status', 'active')->whereNull('deleted_at')->where('is_system', false)
            ->whereDoesntHave('roles', static fn ($roles) => $roles->whereIn('code', ['super_admin', 'academic_admin', 'operator', 'faculty_operator', 'study_program_operator']))
            ->first();
        if (! $lecturer instanceof IamUsers) {
            self::markTestSkipped('IAM actor non-privileged diperlukan untuk fixture rollback quiz Batch 06.');
        }
        $suffix = Str::lower(Str::random(8));
        $courseId = DB::table('lms_course')->insertGetId(['code' => 'QR-'.$suffix, 'name' => 'Quiz rollback', 'status' => 'published']);
        $offeringId = DB::table('lms_course_offering')->insertGetId(['id_lms_course' => $courseId, 'code' => 'QR-O-'.$suffix, 'name' => 'Owned', 'status' => 'ongoing', 'delivery_mode' => 'offline']);
        $foreignOfferingId = DB::table('lms_course_offering')->insertGetId(['id_lms_course' => $courseId, 'code' => 'QR-F-'.$suffix, 'name' => 'Foreign', 'status' => 'ongoing', 'delivery_mode' => 'offline']);
        DB::table('lms_course_member')->insert(['id_lms_course_offering' => $offeringId, 'id_iam_user' => $lecturer->id, 'member_role' => 'instructor', 'status' => 'active']);
        $sectionId = DB::table('lms_section')->insertGetId(['id_lms_course_offering' => $offeringId, 'title' => 'Owned', 'sequence' => 1]);
        $foreignSectionId = DB::table('lms_section')->insertGetId(['id_lms_course_offering' => $foreignOfferingId, 'title' => 'Foreign', 'sequence' => 1]);
        $create = $this->app->make(CreateQuizAggregateAction::class);

        $activityCount = DB::table('lms_activity')->count();
        try {
            $create->execute($sectionId, [
                'title' => 'Must rollback',
                'questions' => [['id_lms_question' => 2147483647, 'score' => 10]],
            ], (string) $lecturer->getAuthIdentifier());
            self::fail('Invalid question must abort the aggregate.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Question tidak tersedia.', $exception->getMessage());
        }
        self::assertSame($activityCount, DB::table('lms_activity')->count());

        $questionId = DB::table('lms_question')->insertGetId([
            'question_type' => 'essay', 'question_text' => 'Weight question', 'default_score' => 10,
            'difficulty' => 'medium', 'status' => 'published', 'metadata' => '{}',
            'created_by' => $lecturer->id, 'updated_by' => $lecturer->id,
        ]);
        $create->execute($sectionId, [
            'title' => 'Weight 60', 'weight_percent' => 60,
            'questions' => [['id_lms_question' => $questionId, 'score' => 10]],
        ], (string) $lecturer->getAuthIdentifier());
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Total bobot grade item course offering tidak boleh melebihi 100%.');
        try {
            $create->execute($sectionId, [
                'title' => 'Weight 50', 'weight_percent' => 50,
                'questions' => [['id_lms_question' => $questionId, 'score' => 10]],
            ], (string) $lecturer->getAuthIdentifier());
        } finally {
            self::assertSame(1, DB::table('lms_grade_item')->where('id_lms_course_offering', $offeringId)->count());
            $foreignActivityId = DB::table('lms_activity')->insertGetId([
                'id_lms_section' => $foreignSectionId, 'activity_type' => 'quiz', 'title' => 'Foreign quiz', 'sequence' => 1,
            ]);
            $foreignQuizId = DB::table('lms_quiz')->insertGetId(['id_lms_activity' => $foreignActivityId]);
            try {
                $this->app->make(ManageCourseQuizWorkspaceAction::class)->batchGradeAnswers(
                    $foreignQuizId,
                    [],
                    (string) $lecturer->getAuthIdentifier(),
                );
                self::fail('Cross-offering grading must be forbidden.');
            } catch (AuthorizationException) {
                self::assertTrue(true);
            }
        }
    }

    public function test_existing_grade_item_crud_is_actor_scoped_and_preserves_gradebook_integrity(): void
    {
        $lecturer = IamUsers::query()->where('status', 'active')->whereNull('deleted_at')->where('is_system', false)
            ->whereDoesntHave('roles', static fn ($roles) => $roles->whereIn('code', ['super_admin', 'academic_admin', 'operator', 'faculty_operator', 'study_program_operator']))
            ->first();
        if (! $lecturer instanceof IamUsers) {
            self::markTestSkipped('IAM actor non-privileged diperlukan untuk fixture grade item Batch 06.');
        }

        $suffix = Str::lower(Str::random(8));
        $courseId = DB::table('lms_course')->insertGetId(['code' => 'GI-'.$suffix, 'name' => 'Grade item', 'status' => 'published']);
        $ownedOfferingId = DB::table('lms_course_offering')->insertGetId(['id_lms_course' => $courseId, 'code' => 'GI-O-'.$suffix, 'name' => 'Owned', 'status' => 'ongoing', 'delivery_mode' => 'offline']);
        $foreignOfferingId = DB::table('lms_course_offering')->insertGetId(['id_lms_course' => $courseId, 'code' => 'GI-F-'.$suffix, 'name' => 'Foreign', 'status' => 'ongoing', 'delivery_mode' => 'offline']);
        DB::table('lms_course_member')->insert(['id_lms_course_offering' => $ownedOfferingId, 'id_iam_user' => $lecturer->id, 'member_role' => 'instructor', 'status' => 'active']);
        $ownedSectionId = DB::table('lms_section')->insertGetId(['id_lms_course_offering' => $ownedOfferingId, 'title' => 'Owned', 'sequence' => 1]);
        $foreignSectionId = DB::table('lms_section')->insertGetId(['id_lms_course_offering' => $foreignOfferingId, 'title' => 'Foreign', 'sequence' => 1]);
        $ownedActivityId = DB::table('lms_activity')->insertGetId(['id_lms_section' => $ownedSectionId, 'activity_type' => 'assignment', 'title' => 'Owned', 'sequence' => 1]);
        $foreignActivityId = DB::table('lms_activity')->insertGetId(['id_lms_section' => $foreignSectionId, 'activity_type' => 'assignment', 'title' => 'Foreign', 'sequence' => 1]);

        $create = $this->app->make(CreateLmsGradeItemAction::class);
        $owned = $create->execute(new CreateGradeItemData([
            'id_lms_course_offering' => $ownedOfferingId,
            'id_lms_activity' => $ownedActivityId,
            'code' => 'owned-'.$suffix,
            'name' => 'Owned item',
            'maximum_score' => 100,
            'weight_percent' => 70,
            'sequence' => 1,
        ]), (string) $lecturer->getAuthIdentifier());
        $foreignId = DB::table('lms_grade_item')->insertGetId([
            'id_lms_course_offering' => $foreignOfferingId,
            'id_lms_activity' => $foreignActivityId,
            'code' => 'foreign-'.$suffix,
            'name' => 'Foreign item',
            'maximum_score' => 100,
            'weight_percent' => 10,
            'sequence' => 1,
        ]);

        try {
            $create->execute(new CreateGradeItemData([
                'id_lms_course_offering' => $ownedOfferingId,
                'code' => 'overweight-'.$suffix,
                'name' => 'Overweight',
                'maximum_score' => 100,
                'weight_percent' => 31,
                'sequence' => 2,
            ]), (string) $lecturer->getAuthIdentifier());
            self::fail('Total weight above 100% must be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('melebihi 100%', $exception->getMessage());
        }

        try {
            $this->app->make(UpdateLmsGradeItemAction::class)->execute(
                (string) $owned->id,
                new UpdateGradeItemData(['id_lms_activity' => $foreignActivityId]),
                (string) $lecturer->getAuthIdentifier(),
            );
            self::fail('Activity from another offering must be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('bukan bagian', $exception->getMessage());
        }

        try {
            $this->app->make(UpdateLmsGradeItemAction::class)->execute(
                (string) $foreignId,
                new UpdateGradeItemData(['name' => 'Forbidden']),
                (string) $lecturer->getAuthIdentifier(),
            );
            self::fail('Cross-offering grade-item mutation must be forbidden.');
        } catch (AuthorizationException) {
            self::assertTrue(true);
        }

        $this->withoutMiddleware(EnsurePermission::class);
        $this->actingAs($lecturer, 'api')->getJson('/api/lms/assessment/grade-item')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $owned->id);
        $this->actingAs($lecturer, 'api')->getJson('/api/lms/assessment/grade-item/'.$foreignId)
            ->assertForbidden();
    }
}
