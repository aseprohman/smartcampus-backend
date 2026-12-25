<?php

namespace Tests\Feature\Modules\LMS;

use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Presentation\Http\Middleware\EnsurePermission;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

final class LmsLecturerWorkspaceApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_routes_permissions_and_openapi_contract_are_synchronized(): void
    {
        $expected = [
            'api/lms/lecturer/classes' => 'permission:lms.instructor.dashboard',
            'api/lms/lecturer/dashboard' => 'permission:lms.instructor.dashboard',
            'api/lms/lecturer/grading-queue' => 'permission:lms.instructor.grading_queue',
            'api/lms/lecturer/calendar' => 'permission:lms.instructor.dashboard',
            'api/lms/learning/course-offering/{offeringId}/participants' => 'permission:lms.instructor.monitoring',
        ];

        foreach ($expected as $uri => $permission) {
            $route = collect(Route::getRoutes()->getRoutes())->first(static fn ($item): bool => $item->uri() === $uri);
            self::assertNotNull($route, $uri);
            self::assertContains($permission, $route->gatherMiddleware(), $uri);
        }

        $document = json_decode((string) file_get_contents(storage_path('api-docs/LMS.openapi.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach (array_keys($expected) as $uri) {
            $openApiPath = '/'.$uri;
            self::assertArrayHasKey($openApiPath, $document['paths']);
            self::assertArrayHasKey('403', $document['paths'][$openApiPath]['get']['responses']);
            self::assertArrayHasKey('422', $document['paths'][$openApiPath]['get']['responses']);
        }
        self::assertArrayHasKey('404', $document['paths']['/api/lms/learning/course-offering/{offeringId}/participants']['get']['responses']);
    }

    public function test_classes_are_actor_scoped_paginated_filterable_and_sort_whitelisted(): void
    {
        $fixture = $this->fixture();
        $correlationId = (string) Str::uuid();

        $response = $this->asActor($fixture['actor'])
            ->withHeader('X-Request-Id', $correlationId)
            ->getJson('/api/lms/lecturer/classes?per_page=1&sort_by=offering_name&sort_direction=desc');

        $response->assertOk()
            ->assertHeader('X-Request-Id', $correlationId)
            ->assertJsonPath('meta.correlation_id', $correlationId)
            ->assertJsonPath('meta.pagination.total', 2)
            ->assertJsonCount(1, 'data');
        self::assertNotContains($fixture['other_offering_id'], collect($response->json('data'))->pluck('offering_id')->all());

        $this->asActor($fixture['actor'])
            ->getJson('/api/lms/lecturer/classes?status=ongoing')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.offering_id', $fixture['own_offering_id']);

        $this->asActor($fixture['actor'])
            ->getJson('/api/lms/lecturer/classes?sort_by=lecturer_iam_user_id')
            ->assertUnprocessable();
    }

    public function test_participants_expose_academic_identity_and_forbid_another_offering(): void
    {
        $fixture = $this->fixture();

        $this->asActor($fixture['actor'])
            ->getJson('/api/lms/learning/course-offering/'.$fixture['own_offering_id'].'/participants?risk_band=high')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonStructure(['data' => [[
                'member_id', 'offering_id', 'identity' => ['nim', 'nama', 'prodi_code', 'prodi', 'kelas'],
                'member_status', 'progress_percentage', 'missing_submission_count', 'overdue_count', 'risk_band',
            ]]])
            ->assertJsonPath('data.0.risk_band', 'high');

        $this->asActor($fixture['actor'])
            ->getJson('/api/lms/learning/course-offering/'.$fixture['other_offering_id'].'/participants')
            ->assertForbidden();

        $this->asActor($fixture['actor'])
            ->getJson('/api/lms/learning/course-offering/2147483647/participants')
            ->assertNotFound();

        $this->asActor($fixture['actor'])
            ->getJson('/api/lms/learning/course-offering/'.$fixture['own_offering_id'].'/workspace')
            ->assertOk()
            ->assertJsonStructure(['data' => [
                'offering', 'course', 'academic_context', 'actor_membership', 'counts',
                'next_meeting', 'next_due',
            ]])
            ->assertJsonPath('data.actor_membership.member_role', 'instructor')
            ->assertJsonPath('data.counts.participants', 1);
    }

    public function test_dashboard_calendar_and_grading_queue_use_only_actor_offerings(): void
    {
        $fixture = $this->fixture();

        $this->asActor($fixture['actor'])->getJson('/api/lms/lecturer/dashboard')
            ->assertOk()
            ->assertJsonPath('data.summary.active_classes', 2)
            ->assertJsonPath('data.summary.pending_submission_grading', 1)
            ->assertJsonPath('data.summary.pending_quiz_grading', 0)
            ->assertJsonPath('data.summary.risk_participant_count', 1)
            ->assertJsonStructure(['data' => ['summary', 'upcoming_items', 'grading_queue', 'classes', 'risks']]);

        $from = now()->subDay()->toIso8601String();
        $to = now()->addDays(2)->toIso8601String();
        $calendar = $this->asActor($fixture['actor'])->getJson('/api/lms/lecturer/calendar?'.http_build_query([
            'from' => $from, 'to' => $to, 'offering_ids' => [$fixture['own_offering_id']],
            'event_type' => ['activity_due_assignment'],
        ]));
        $calendar->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.offering_id', $fixture['own_offering_id']);

        $grading = $this->asActor($fixture['actor'])
            ->getJson('/api/lms/lecturer/grading-queue?assessment_type=assignment&status=pending');
        $grading->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.offering_id', $fixture['own_offering_id'])
            ->assertJsonPath('data.0.pending_count', 1);
        self::assertNotContains($fixture['other_offering_id'], collect($grading->json('data'))->pluck('offering_id')->all());
    }

    public function test_collection_workspaces_return_empty_data_when_actor_has_no_teaching_membership(): void
    {
        $fixture = $this->fixture();
        DB::table('lms_course_member')
            ->where('id_iam_user', $fixture['actor']->id)
            ->whereIn('member_role', ['owner', 'instructor', 'assistant'])
            ->delete();

        $this->asActor($fixture['actor'])
            ->getJson('/api/lms/lecturer/classes')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->asActor($fixture['actor'])
            ->getJson('/api/lms/lecturer/grading-queue')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->asActor($fixture['actor'])
            ->getJson('/api/lms/lecturer/calendar?'.http_build_query([
                'from' => now()->startOfWeek()->toDateString(),
                'to' => now()->endOfWeek()->toDateString(),
                'page' => 1,
                'per_page' => 100,
            ]))
            ->assertOk()
            ->assertJsonCount(0, 'data');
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
        $actor = IamUsers::query()->where('status', 'active')->whereNull('deleted_at')->where('is_system', false)
            ->whereDoesntHave('roles', static fn ($roles) => $roles->whereIn('code', [
                'super_admin', 'academic_admin', 'operator', 'faculty_operator', 'study_program_operator',
            ]))->orderBy('id')->first();
        if (! $actor instanceof IamUsers) {
            self::markTestSkipped('IAM actor non-privileged diperlukan untuk fixture lecturer workspace.');
        }
        $users = IamUsers::query()->where('status', 'active')->whereNull('deleted_at')
            ->whereKeyNot($actor->id)->orderBy('id')->limit(3)->get();
        if ($users->count() < 3) {
            self::markTestSkipped('Empat IAM user aktif diperlukan untuk fixture lecturer workspace.');
        }

        $otherActor = $users[0];
        $participant = $users[1];
        $otherParticipant = $users[2];
        $suffix = Str::lower(Str::random(10));
        $courseId = DB::table('lms_course')->insertGetId([
            'code' => 'API-'.$suffix, 'name' => 'Workspace API '.$suffix, 'status' => 'published',
        ]);

        $ownOfferingId = DB::table('lms_course_offering')->insertGetId([
            'id_lms_course' => $courseId, 'code' => 'OWN-'.$suffix, 'name' => 'Own A '.$suffix,
            'status' => 'ongoing', 'delivery_mode' => 'online',
        ]);
        $secondOwnOfferingId = DB::table('lms_course_offering')->insertGetId([
            'id_lms_course' => $courseId, 'code' => 'OWN2-'.$suffix, 'name' => 'Own B '.$suffix,
            'status' => 'published', 'delivery_mode' => 'offline',
        ]);
        $otherOfferingId = DB::table('lms_course_offering')->insertGetId([
            'id_lms_course' => $courseId, 'code' => 'OTHER-'.$suffix, 'name' => 'Other '.$suffix,
            'status' => 'ongoing', 'delivery_mode' => 'online',
        ]);

        DB::table('lms_course_member')->insert([
            ['id_lms_course_offering' => $ownOfferingId, 'id_iam_user' => $actor->id, 'member_role' => 'instructor', 'status' => 'active'],
            ['id_lms_course_offering' => $secondOwnOfferingId, 'id_iam_user' => $actor->id, 'member_role' => 'assistant', 'status' => 'active'],
            ['id_lms_course_offering' => $otherOfferingId, 'id_iam_user' => $otherActor->id, 'member_role' => 'instructor', 'status' => 'active'],
        ]);
        $participantMemberId = DB::table('lms_course_member')->insertGetId([
            'id_lms_course_offering' => $ownOfferingId, 'id_iam_user' => $participant->id,
            'member_role' => 'participant', 'status' => 'active', 'progress_percentage' => 25,
            'enrolled_at' => now()->subDays(20),
        ]);
        $otherParticipantMemberId = DB::table('lms_course_member')->insertGetId([
            'id_lms_course_offering' => $otherOfferingId, 'id_iam_user' => $otherParticipant->id,
            'member_role' => 'participant', 'status' => 'active', 'progress_percentage' => 80,
            'enrolled_at' => now(),
        ]);

        $sectionId = DB::table('lms_section')->insertGetId([
            'id_lms_course_offering' => $ownOfferingId, 'title' => 'API Section', 'sequence' => 1, 'is_published' => true,
        ]);
        $activityId = DB::table('lms_activity')->insertGetId([
            'id_lms_section' => $sectionId, 'activity_type' => 'assignment', 'title' => 'API Assignment',
            'sequence' => 1, 'is_required' => true, 'is_published' => true, 'due_at' => now()->addDay(),
        ]);
        $assignmentId = DB::table('lms_assignment')->insertGetId(['id_lms_activity' => $activityId]);
        DB::table('lms_submission')->insert([
            'id_lms_assignment' => $assignmentId, 'id_lms_course_member' => $participantMemberId,
            'status' => 'submitted', 'submitted_at' => now(), 'created_at' => now(),
        ]);

        $otherSectionId = DB::table('lms_section')->insertGetId([
            'id_lms_course_offering' => $otherOfferingId, 'title' => 'Other Section', 'sequence' => 1, 'is_published' => true,
        ]);
        $otherActivityId = DB::table('lms_activity')->insertGetId([
            'id_lms_section' => $otherSectionId, 'activity_type' => 'assignment', 'title' => 'Other Assignment',
            'sequence' => 1, 'is_published' => true, 'due_at' => now()->addDay(),
        ]);
        $otherAssignmentId = DB::table('lms_assignment')->insertGetId(['id_lms_activity' => $otherActivityId]);
        DB::table('lms_submission')->insert([
            'id_lms_assignment' => $otherAssignmentId, 'id_lms_course_member' => $otherParticipantMemberId,
            'status' => 'submitted', 'submitted_at' => now(), 'created_at' => now(),
        ]);

        return compact('actor', 'ownOfferingId', 'secondOwnOfferingId', 'otherOfferingId') + [
            'own_offering_id' => $ownOfferingId,
            'other_offering_id' => $otherOfferingId,
        ];
    }
}
