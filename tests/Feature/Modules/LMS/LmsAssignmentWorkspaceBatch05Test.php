<?php

namespace Tests\Feature\Modules\LMS;

use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Presentation\Http\Middleware\EnsurePermission;
use App\Modules\LMS\Application\Actions\Learning\CreateAssignmentAggregateAction;
use App\Modules\LMS\Application\Actions\Learning\ManageCourseAssignmentWorkspaceAction;
use App\Modules\LMS\Application\Actions\Learning\UpdateAssignmentAggregateAction;
use App\Modules\LMS\Application\Queries\Assessment\GetAssignmentGradingWorkspaceQuery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

final class LmsAssignmentWorkspaceBatch05Test extends TestCase
{
    use DatabaseTransactions;

    public function test_batch_05_openapi_contract_uses_existing_permissions_requests_and_resources(): void
    {
        $document = json_decode((string) file_get_contents(storage_path('api-docs/LMS.openapi.json')), true, 512, JSON_THROW_ON_ERROR);
        $contracts = [
            ['/api/lms/learning/sections/{sectionId}/assignment', 'post', 'lms.learning.assignment.store', 'AssignmentAggregateResource'],
            ['/api/lms/learning/assignments/{assignmentId}/aggregate', 'put', 'lms.learning.assignment.update', 'AssignmentAggregateResource'],
            ['/api/lms/assessment/assignments/{assignmentId}/grading-workspace', 'get', 'lms.assessment.submission.index', 'AssignmentGradingWorkspaceResource'],
        ];

        foreach ($contracts as [$path, $method, $permission, $resource]) {
            $operation = $document['paths'][$path][$method];
            self::assertSame($permission, $operation['x-permission']);
            self::assertArrayHasKey('403', $operation['responses']);
            self::assertArrayHasKey($resource, $document['components']['schemas']);
        }
        self::assertArrayHasKey('participant_queue', $document['components']['schemas']['AssignmentGradingWorkspaceResource']['properties']);
        self::assertArrayHasKey('submission_summary', $document['components']['schemas']['AssignmentAggregateResource']['properties']);
    }

    public function test_batch_05_routes_are_permission_protected_and_actor_scoped(): void
    {
        $fixture = $this->fixture();

        foreach ([
            'api/lms/learning/sections/{sectionId}/assignment',
            'api/lms/learning/assignments/{assignmentId}/aggregate',
            'api/lms/assessment/assignments/{assignmentId}/grading-workspace',
        ] as $uri) {
            $route = collect(Route::getRoutes()->getRoutes())->first(static fn ($route): bool => $route->uri() === $uri);
            self::assertNotNull($route, "Route {$uri} tidak ditemukan.");
            self::assertContains('auth:api', $route->gatherMiddleware());
            self::assertNotEmpty(array_filter($route->gatherMiddleware(), static fn (string $middleware): bool => str_starts_with($middleware, 'permission:')));
        }

        $created = $this->asActor($fixture['lecturer'])->postJson(
            '/api/lms/learning/sections/'.$fixture['section_id'].'/assignment',
            $this->assignmentPayload(),
        )->assertCreated();
        $assignmentId = (int) $created->json('data.assignment.id');

        $this->asActor($fixture['other_actor'])
            ->getJson('/api/lms/assessment/assignments/'.$assignmentId.'/grading-workspace')
            ->assertForbidden();
        $this->asActor($fixture['lecturer'])
            ->getJson('/api/lms/assessment/assignments/'.$assignmentId.'/grading-workspace')
            ->assertOk()
            ->assertJsonPath('data.header.assignment_id', $assignmentId)
            ->assertJsonStructure(['data' => ['participant_queue' => ['items' => [['course_member_id', 'nim', 'nama', 'status']]]]]);
    }

    public function test_aggregate_create_rolls_back_and_historical_updates_are_guarded(): void
    {
        $fixture = $this->fixture();
        $create = $this->app->make(CreateAssignmentAggregateAction::class);
        $before = DB::table('lms_assignment')->count();

        try {
            $create->execute($fixture['section_id'], [
                ...$this->assignmentPayload(),
                'rubric' => [
                    'name' => 'Invalid Rubric',
                    'criteria' => [[
                        'title' => 'Criterion', 'weight_percent' => 80, 'max_score' => 100,
                        'levels' => [['label' => 'Good', 'score' => 100]],
                    ]],
                ],
            ], (string) $fixture['lecturer']->getAuthIdentifier());
            self::fail('Rubric dengan bobot bukan 100 harus ditolak.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('100%', $exception->getMessage());
        }
        self::assertSame($before, DB::table('lms_assignment')->count());

        $aggregate = $create->execute($fixture['section_id'], [
            ...$this->assignmentPayload(),
            'max_attempts' => 3,
            'assignment_mode' => 'group',
            'one_submission_per_group' => true,
            'groups' => [[
                'name' => 'Team One',
                'code' => 'T1',
                'member_ids' => [$fixture['participant_member_id']],
            ]],
            'rubric' => [
                'name' => 'Rubric',
                'criteria' => [[
                    'title' => 'Quality', 'weight_percent' => 100, 'max_score' => 100,
                    'levels' => [['label' => 'Excellent', 'score' => 100]],
                ]],
            ],
        ], (string) $fixture['lecturer']->getAuthIdentifier());
        $assignmentId = (int) $aggregate['assignment']['id'];
        $timestamp = now();
        DB::table('lms_submission')->insert([
            'id_lms_assignment' => $assignmentId,
            'id_lms_course_member' => $fixture['participant_member_id'],
            'id_lms_assignment_group' => $aggregate['groups'][0]['id'],
            'attempt_no' => 2,
            'status' => 'submitted',
            'submitted_at' => $timestamp,
            'is_late' => false,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        $update = $this->app->make(UpdateAssignmentAggregateAction::class);
        foreach ([
            ['max_attempts' => 1],
            ['assignment_mode' => 'individual'],
            ['groups' => []],
        ] as $unsafeUpdate) {
            try {
                $update->execute($assignmentId, $unsafeUpdate, (string) $fixture['lecturer']->getAuthIdentifier());
                self::fail('Update historis yang invalid harus ditolak.');
            } catch (InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
        self::assertSame(2, (int) DB::table('lms_submission')->where('id_lms_assignment', $assignmentId)->value('attempt_no'));
    }

    public function test_grading_applies_late_penalty_rubric_resubmission_similarity_and_batch_atomicity(): void
    {
        $fixture = $this->fixture();
        $aggregate = $this->app->make(CreateAssignmentAggregateAction::class)->execute(
            $fixture['section_id'],
            [
                ...$this->assignmentPayload(),
                'max_attempts' => 2,
                'late_penalty_percent' => 10,
                'plagiarism_check' => true,
                'similarity_threshold_percent' => 25,
                'rubric' => [
                    'name' => 'Rubric',
                    'criteria' => [[
                        'title' => 'Quality', 'weight_percent' => 100, 'max_score' => 100,
                        'levels' => [['label' => 'Excellent', 'score' => 100]],
                    ]],
                ],
            ],
            (string) $fixture['lecturer']->getAuthIdentifier(),
        );
        $assignmentId = (int) $aggregate['assignment']['id'];
        $criterionId = (int) $aggregate['rubric']['criteria'][0]['id'];
        $levelId = (int) $aggregate['rubric']['criteria'][0]['levels'][0]['id'];
        $timestamp = now();
        $submissionId = DB::table('lms_submission')->insertGetId([
            'id_lms_assignment' => $assignmentId,
            'id_lms_course_member' => $fixture['participant_member_id'],
            'attempt_no' => 1,
            'status' => 'submitted',
            'submitted_at' => $timestamp,
            'is_late' => true,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
        DB::table('lms_submission_similarity_result')->insert([
            'id_lms_submission' => $submissionId,
            'provider' => 'internal',
            'status' => 'completed',
            'similarity_percent' => 12.5,
            'external_reference' => 'must-not-leak',
            'metadata' => json_encode(['secret' => 'must-not-leak']),
            'checked_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $manage = $this->app->make(ManageCourseAssignmentWorkspaceAction::class);
        $graded = $manage->grade($submissionId, [
            'raw_score' => 100,
            'publish_grade' => true,
            'rubric_scores' => [[
                'criterion_id' => $criterionId,
                'level_id' => $levelId,
                'score' => 90,
            ]],
        ], true, (string) $fixture['lecturer']->getAuthIdentifier());
        self::assertSame('90.00', (string) $graded['submission']['score']);
        self::assertDatabaseHas('lms_submission_rubric_score', [
            'id_lms_submission' => $submissionId,
            'id_lms_assignment_rubric_level' => $levelId,
        ]);

        $manage->requestResubmission($submissionId, ['reason' => 'Revise'], (string) $fixture['lecturer']->getAuthIdentifier());
        self::assertSame('resubmission_required', DB::table('lms_submission')->where('id', $submissionId)->value('status'));

        $workspace = $this->app->make(GetAssignmentGradingWorkspaceQuery::class)->execute(
            $assignmentId,
            ['submission_id' => $submissionId],
            (string) $fixture['lecturer']->getAuthIdentifier(),
        );
        $encoded = json_encode($workspace, JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString('must-not-leak', $encoded);
        self::assertSame(12.5, (float) data_get($workspace, 'selected_submission.similarity.0.similarity_percent'));

        $secondSubmissionId = DB::table('lms_submission')->insertGetId([
            'id_lms_assignment' => $assignmentId,
            'id_lms_course_member' => $fixture['other_participant_member_id'],
            'attempt_no' => 1,
            'status' => 'submitted',
            'submitted_at' => $timestamp,
            'is_late' => false,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
        $existingGrades = DB::table('lms_grade')->count();
        try {
            $manage->batchGrade($assignmentId, ['finalize' => true, 'grades' => [
                ['submission_id' => $submissionId, 'raw_score' => 80],
                ['submission_id' => $secondSubmissionId, 'raw_score' => 1000],
            ]], (string) $fixture['lecturer']->getAuthIdentifier());
            self::fail('Batch grade invalid harus rollback atomik.');
        } catch (InvalidArgumentException) {
            self::assertSame($existingGrades, DB::table('lms_grade')->count());
        }
    }

    /** @return $this */
    private function asActor(IamUsers $actor): static
    {
        $this->withoutMiddleware(EnsurePermission::class);

        return $this->actingAs($actor, 'api');
    }

    /** @return array<string, mixed> */
    private function fixture(): array
    {
        $actors = IamUsers::query()->where('status', 'active')->whereNull('deleted_at')->where('is_system', false)
            ->whereDoesntHave('roles', static fn ($roles) => $roles->whereIn('code', [
                'super_admin', 'academic_admin', 'operator', 'faculty_operator', 'study_program_operator',
            ]))->orderBy('id')->limit(4)->get();
        if ($actors->count() < 4) {
            self::markTestSkipped('Empat IAM actor non-privileged diperlukan untuk fixture assignment Batch 05.');
        }
        [$lecturer, $otherActor, $participant, $otherParticipant] = $actors->all();
        $suffix = Str::lower(Str::random(10));
        $courseId = DB::table('lms_course')->insertGetId([
            'code' => 'ASG-'.$suffix,
            'name' => 'Assignment '.$suffix,
            'status' => 'published',
        ]);
        $offeringId = DB::table('lms_course_offering')->insertGetId([
            'id_lms_course' => $courseId,
            'code' => 'ASG-OFFER-'.$suffix,
            'name' => 'Assignment Offering '.$suffix,
            'status' => 'ongoing',
            'delivery_mode' => 'offline',
        ]);
        DB::table('lms_course_member')->insert([
            'id_lms_course_offering' => $offeringId,
            'id_iam_user' => $lecturer->id,
            'member_role' => 'instructor',
            'status' => 'active',
        ]);
        $participantMemberId = DB::table('lms_course_member')->insertGetId([
            'id_lms_course_offering' => $offeringId,
            'id_iam_user' => $participant->id,
            'member_role' => 'participant',
            'status' => 'active',
        ]);
        $otherParticipantMemberId = DB::table('lms_course_member')->insertGetId([
            'id_lms_course_offering' => $offeringId,
            'id_iam_user' => $otherParticipant->id,
            'member_role' => 'participant',
            'status' => 'active',
        ]);
        $sectionId = DB::table('lms_section')->insertGetId([
            'id_lms_course_offering' => $offeringId,
            'title' => 'Assignments',
            'sequence' => 1,
        ]);

        return compact('lecturer', 'otherActor', 'offeringId', 'sectionId', 'participantMemberId', 'otherParticipantMemberId') + [
            'other_actor' => $otherActor,
            'offering_id' => $offeringId,
            'section_id' => $sectionId,
            'participant_member_id' => $participantMemberId,
            'other_participant_member_id' => $otherParticipantMemberId,
        ];
    }

    /** @return array<string, mixed> */
    private function assignmentPayload(): array
    {
        return [
            'title' => 'Assignment Batch 05',
            'description' => 'Aggregate contract test',
            'available_from' => now()->addHour()->toIso8601String(),
            'due_at' => now()->addDays(2)->toIso8601String(),
            'available_until' => now()->addDays(3)->toIso8601String(),
            'maximum_score' => 100,
            'weight_percent' => 20,
            'assignment_mode' => 'individual',
            'submission_type' => 'text_file',
            'allow_late_submission' => true,
        ];
    }
}
