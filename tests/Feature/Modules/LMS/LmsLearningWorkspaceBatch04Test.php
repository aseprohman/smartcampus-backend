<?php

namespace Tests\Feature\Modules\LMS;

use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Presentation\Http\Middleware\EnsurePermission;
use App\Modules\LMS\Application\Queries\Learning\GetLmsCourseLearningTreeQuery;
use App\Modules\LMS\Application\Services\Learning\LmsSectionHierarchyService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class LmsLearningWorkspaceBatch04Test extends TestCase
{
    use DatabaseTransactions;

    public function test_tree_route_contract_ordering_nested_sections_and_typed_details_are_bounded(): void
    {
        $fixture = $this->fixture();

        $route = collect(Route::getRoutes()->getRoutes())
            ->first(static fn ($route): bool => $route->uri() === 'api/lms/learning/course-offering/{offeringId}/tree');
        self::assertNotNull($route);
        self::assertContains('permission:lms.learning.course_offering.workspace', $route->gatherMiddleware());
        $document = json_decode((string) file_get_contents(storage_path('api-docs/LMS.openapi.json')), true, 512, JSON_THROW_ON_ERROR);
        $operation = $document['paths']['/api/lms/learning/course-offering/{offeringId}/tree']['get'];
        self::assertSame('lms.learning.course_offering.workspace', $operation['x-permission']);
        self::assertArrayHasKey('403', $operation['responses']);
        self::assertArrayHasKey('404', $operation['responses']);
        self::assertArrayHasKey('422', $operation['responses']);
        self::assertSame('type', $document['components']['schemas']['LmsCourseLearningTreeResource']['properties']['sections']['items']['properties']['activities']['items']['properties']['detail']['anyOf'][0]['discriminator']['propertyName']);

        $response = $this->asActor($fixture['actor'])
            ->getJson('/api/lms/learning/course-offering/'.$fixture['offering_id'].'/tree');

        $response->assertOk()
            ->assertJsonPath('data.offering.id', $fixture['offering_id'])
            ->assertJsonPath('data.sections.0.title', 'Root One')
            ->assertJsonPath('data.sections.0.children.0.title', 'Nested')
            ->assertJsonPath('data.sections.1.title', 'Root Two')
            ->assertJsonPath('data.sections.0.children.0.activities.0.detail.type', 'content')
            ->assertJsonPath('data.sections.0.children.0.activities.1.detail.type', 'assignment')
            ->assertJsonPath('data.sections.0.children.0.activities.2.detail.type', 'quiz')
            ->assertJsonPath('data.sections.0.children.0.activities.3.detail.type', 'discussion')
            ->assertJsonPath('data.sections.0.children.0.activities.4.detail.type', 'academic_meeting')
            ->assertJsonPath('data.sections.0.children.0.activities.4.detail.jadwal_ke', 3)
            ->assertJsonPath('data.sections.0.children.0.activities.4.detail.realisasi.count', 1);

        $queries = [];
        DB::listen(static function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });
        $tree = $this->app->make(GetLmsCourseLearningTreeQuery::class)->execute(
            $fixture['offering_id'],
            (string) $fixture['actor']->getAuthIdentifier(),
        );
        self::assertNotNull($tree);
        self::assertLessThanOrEqual(15, count($queries), 'Tree query count must remain independent of section/activity cardinality.');
    }

    public function test_tree_is_actor_scoped_and_missing_offering_is_not_found(): void
    {
        $fixture = $this->fixture();

        $this->asActor($fixture['actor'])
            ->getJson('/api/lms/learning/course-offering/'.$fixture['other_offering_id'].'/tree')
            ->assertForbidden();

        $this->asActor($fixture['actor'])
            ->getJson('/api/lms/learning/course-offering/2147483647/tree')
            ->assertNotFound();

        $this->asActor($fixture['actor'])->putJson('/api/lms/learning/activity/'.$fixture['assignment_activity_id'], [
            'id_lms_section' => $fixture['other_root_section_id'],
        ])->assertForbidden();
        $this->asActor($fixture['actor'])->putJson('/api/lms/learning/section/'.$fixture['root_section_id'], [
            'id_lms_course_offering' => $fixture['other_offering_id'],
        ])->assertForbidden();
    }

    public function test_meeting_reference_rejects_cross_offering_and_deleted_planning_is_not_resolved(): void
    {
        $fixture = $this->fixture();

        $this->asActor($fixture['actor'])->postJson('/api/lms/learning/activity', [
            'id_lms_section' => $fixture['nested_section_id'],
            'activity_type' => 'meeting',
            'title' => 'Cross Offering Meeting',
            'sequence' => 20,
            'source_type' => 'academic_meeting',
            'source_id' => $fixture['other_planning_id'],
        ])->assertUnprocessable()->assertJsonValidationErrors('source_id');

        $deletedPlanningId = DB::table('jadwal_kelas_matkul_planning')->insertGetId([
            'id_jadwal_kelas_matkul' => $fixture['schedule_id'],
            'jadwal_ke' => 10,
            'tanggal' => now()->addWeeks(10)->toDateString(),
            'deleted_at' => now(),
        ]);
        $deletedMeetingId = DB::table('lms_activity')->insertGetId([
            'id_lms_section' => $fixture['nested_section_id'],
            'activity_type' => 'meeting',
            'title' => 'Deleted Planning',
            'sequence' => 21,
            'source_type' => 'academic_meeting',
            'source_id' => $deletedPlanningId,
            'is_published' => false,
        ]);

        $response = $this->asActor($fixture['actor'])
            ->getJson('/api/lms/learning/course-offering/'.$fixture['offering_id'].'/tree')
            ->assertOk();
        $meeting = collect($response->json('data.sections.0.children.0.activities'))
            ->firstWhere('id', $deletedMeetingId);
        self::assertNull($meeting['detail']);
    }

    public function test_incomplete_typed_activity_cannot_be_published_and_section_hierarchy_is_validated(): void
    {
        $fixture = $this->fixture();
        $incompleteActivityId = DB::table('lms_activity')->insertGetId([
            'id_lms_section' => $fixture['nested_section_id'],
            'activity_type' => 'assignment',
            'title' => 'Incomplete Assignment',
            'sequence' => 30,
            'is_published' => false,
        ]);

        $this->asActor($fixture['actor'])
            ->postJson('/api/lms/learning/activity/'.$incompleteActivityId.'/publish')
            ->assertUnprocessable()->assertJsonValidationErrors('is_published');
        self::assertFalse((bool) DB::table('lms_activity')->where('id', $incompleteActivityId)->value('is_published'));

        $hierarchy = $this->app->make(LmsSectionHierarchyService::class);
        try {
            $hierarchy->assertValid($fixture['offering_id'], $fixture['root_section_id'], 1, $fixture['root_section_id']);
            self::fail('Self-parent harus ditolak.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('parent_id', $exception->errors());
        }

        try {
            $hierarchy->assertValid($fixture['offering_id'], $fixture['nested_section_id'], 2);
            self::fail('Hierarchy lebih dari dua tingkat harus ditolak.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('parent_id', $exception->errors());
        }

        try {
            $hierarchy->assertValid($fixture['offering_id'], $fixture['other_root_section_id'], 2);
            self::fail('Parent lintas offering harus ditolak.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('parent_id', $exception->errors());
        }

        try {
            $hierarchy->assertValid($fixture['offering_id'], null, 2);
            self::fail('Sequence root yang duplicate harus ditolak.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('sequence', $exception->errors());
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
        $actor = IamUsers::query()->where('status', 'active')->whereNull('deleted_at')->where('is_system', false)
            ->whereDoesntHave('roles', static fn ($roles) => $roles->whereIn('code', [
                'super_admin', 'academic_admin', 'operator', 'faculty_operator', 'study_program_operator',
            ]))->orderBy('id')->first();
        if (! $actor instanceof IamUsers) {
            self::markTestSkipped('IAM actor non-privileged diperlukan untuk fixture learning workspace.');
        }

        $schedules = DB::table('jadwal_kelas_matkul as schedule')
            ->whereNull('schedule.deleted_at')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')->from('lms_course_offering as offering')
                    ->whereColumn('offering.id_jadwal_kelas_matkul', 'schedule.id')
                    ->whereNull('offering.deleted_at');
            })->orderBy('schedule.id')->limit(2)->pluck('schedule.id');
        if ($schedules->count() < 2) {
            self::markTestSkipped('Dua jadwal akademik tanpa offering diperlukan untuk fixture meeting.');
        }
        $scheduleId = (int) $schedules[0];
        $otherScheduleId = (int) $schedules[1];

        $suffix = Str::lower(Str::random(10));
        $courseId = DB::table('lms_course')->insertGetId([
            'code' => 'TREE-'.$suffix, 'name' => 'Learning Tree '.$suffix, 'status' => 'published',
        ]);
        $offeringId = DB::table('lms_course_offering')->insertGetId([
            'id_lms_course' => $courseId, 'id_jadwal_kelas_matkul' => $scheduleId,
            'code' => 'TREE-OWN-'.$suffix, 'name' => 'Tree Own '.$suffix,
            'status' => 'ongoing', 'delivery_mode' => 'offline',
        ]);
        $otherOfferingId = DB::table('lms_course_offering')->insertGetId([
            'id_lms_course' => $courseId, 'id_jadwal_kelas_matkul' => $otherScheduleId,
            'code' => 'TREE-OTHER-'.$suffix, 'name' => 'Tree Other '.$suffix,
            'status' => 'ongoing', 'delivery_mode' => 'offline',
        ]);
        DB::table('lms_course_member')->insert([
            'id_lms_course_offering' => $offeringId, 'id_iam_user' => $actor->id,
            'member_role' => 'instructor', 'status' => 'active',
        ]);

        $rootSectionId = DB::table('lms_section')->insertGetId([
            'id_lms_course_offering' => $offeringId, 'title' => 'Root One', 'sequence' => 1,
        ]);
        DB::table('lms_section')->insert([
            'id_lms_course_offering' => $offeringId, 'title' => 'Root Two', 'sequence' => 2,
        ]);
        $nestedSectionId = DB::table('lms_section')->insertGetId([
            'id_lms_course_offering' => $offeringId, 'parent_id' => $rootSectionId,
            'title' => 'Nested', 'sequence' => 1,
        ]);
        $otherRootSectionId = DB::table('lms_section')->insertGetId([
            'id_lms_course_offering' => $otherOfferingId, 'title' => 'Other Root', 'sequence' => 1,
        ]);

        $activityIds = [];
        foreach (['content', 'assignment', 'quiz', 'discussion'] as $index => $type) {
            $activityIds[$type] = DB::table('lms_activity')->insertGetId([
                'id_lms_section' => $nestedSectionId, 'activity_type' => $type,
                'title' => ucfirst($type), 'sequence' => $index + 1, 'is_published' => false,
            ]);
        }
        $contentId = DB::table('lms_content')->insertGetId([
            'title' => 'Tree Content', 'content_type' => 'text', 'body' => 'Body', 'status' => 'published',
        ]);
        DB::table('lms_content_activity')->insert([
            'id_lms_activity' => $activityIds['content'], 'id_lms_content' => $contentId, 'created_at' => now(),
        ]);
        DB::table('lms_assignment')->insert(['id_lms_activity' => $activityIds['assignment']]);
        DB::table('lms_quiz')->insert(['id_lms_activity' => $activityIds['quiz']]);
        DB::table('lms_discussion')->insert(['id_lms_activity' => $activityIds['discussion']]);

        $planningId = DB::table('jadwal_kelas_matkul_planning')->insertGetId([
            'id_jadwal_kelas_matkul' => $scheduleId, 'jadwal_ke' => 3,
            'tanggal' => now()->addWeek()->toDateString(), 'jam_start' => '08:00:00', 'jam_end' => '09:40:00',
            'is_approved' => true, 'is_uts' => false, 'is_uas' => false,
        ]);
        $otherPlanningId = DB::table('jadwal_kelas_matkul_planning')->insertGetId([
            'id_jadwal_kelas_matkul' => $otherScheduleId, 'jadwal_ke' => 4,
            'tanggal' => now()->addWeeks(2)->toDateString(), 'is_approved' => true,
        ]);
        DB::table('jadwal_kelas_matkul_realisasi')->insert([
            'id_jadwal_kelas_matkul_planning' => $planningId,
            'tanggal' => now()->addWeek()->toDateString(), 'is_online' => true,
        ]);
        DB::table('lms_activity')->insert([
            'id_lms_section' => $nestedSectionId, 'activity_type' => 'meeting',
            'title' => 'Academic Meeting', 'sequence' => 5, 'source_type' => 'academic_meeting',
            'source_id' => $planningId, 'is_published' => false,
        ]);

        return [
            'actor' => $actor,
            'offering_id' => $offeringId,
            'other_offering_id' => $otherOfferingId,
            'schedule_id' => $scheduleId,
            'root_section_id' => $rootSectionId,
            'nested_section_id' => $nestedSectionId,
            'other_root_section_id' => $otherRootSectionId,
            'other_planning_id' => $otherPlanningId,
            'assignment_activity_id' => $activityIds['assignment'],
        ];
    }
}
