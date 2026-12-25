<?php

namespace Tests\Feature\Modules\LMS;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class LmsLecturerReadModelTest extends TestCase
{
    use DatabaseTransactions;

    public function test_lecturer_read_models_preserve_cardinality_and_workflow_counts(): void
    {
        $userIds = DB::table('iam_users')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->limit(4)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if (count($userIds) < 4) {
            self::markTestSkipped('Empat IAM user diperlukan untuk fixture read model LMS.');
        }

        [$primaryLecturerId, $teamLecturerId, $firstParticipantId, $secondParticipantId] = $userIds;
        $suffix = Str::lower(Str::random(10));
        $courseId = DB::table('lms_course')->insertGetId([
            'code' => 'RM-'.$suffix,
            'name' => 'Read Model '.$suffix,
            'status' => 'published',
        ]);

        $emptyOfferingId = DB::table('lms_course_offering')->insertGetId([
            'id_lms_course' => $courseId,
            'code' => 'RM-EMPTY-'.$suffix,
            'name' => 'Empty Offering '.$suffix,
            'status' => 'ongoing',
        ]);
        DB::table('lms_course_member')->insert([
            'id_lms_course_offering' => $emptyOfferingId,
            'id_iam_user' => $primaryLecturerId,
            'member_role' => 'instructor',
            'status' => 'active',
        ]);
        DB::table('lms_course_member')->insert([
            'id_lms_course_offering' => $emptyOfferingId,
            'id_iam_user' => $firstParticipantId,
            'member_role' => 'participant',
            'status' => 'active',
            'deleted_at' => now(),
        ]);

        $offeringId = DB::table('lms_course_offering')->insertGetId([
            'id_lms_course' => $courseId,
            'code' => 'RM-TEAM-'.$suffix,
            'name' => 'Team Offering '.$suffix,
            'status' => 'ongoing',
        ]);
        DB::table('lms_course_member')->insert([
            [
                'id_lms_course_offering' => $offeringId,
                'id_iam_user' => $primaryLecturerId,
                'member_role' => 'instructor',
                'status' => 'active',
            ],
            [
                'id_lms_course_offering' => $offeringId,
                'id_iam_user' => $primaryLecturerId,
                'member_role' => 'assistant',
                'status' => 'active',
            ],
            [
                'id_lms_course_offering' => $offeringId,
                'id_iam_user' => $teamLecturerId,
                'member_role' => 'assistant',
                'status' => 'active',
            ],
        ]);
        $firstParticipantMemberId = DB::table('lms_course_member')->insertGetId([
            'id_lms_course_offering' => $offeringId,
            'id_iam_user' => $firstParticipantId,
            'member_role' => 'participant',
            'status' => 'active',
            'progress_percentage' => 25,
        ]);
        DB::table('lms_course_member')->insert([
            'id_lms_course_offering' => $offeringId,
            'id_iam_user' => $secondParticipantId,
            'member_role' => 'participant',
            'status' => 'active',
            'progress_percentage' => 75,
        ]);

        $sectionId = DB::table('lms_section')->insertGetId([
            'id_lms_course_offering' => $offeringId,
            'title' => 'Read Model Section',
            'sequence' => 1,
            'is_published' => true,
        ]);
        $assignmentActivityId = DB::table('lms_activity')->insertGetId([
            'id_lms_section' => $sectionId,
            'activity_type' => 'assignment',
            'title' => 'Published Assignment',
            'sequence' => 1,
            'is_published' => true,
            'due_at' => now()->addDay(),
        ]);
        $quizActivityId = DB::table('lms_activity')->insertGetId([
            'id_lms_section' => $sectionId,
            'activity_type' => 'quiz',
            'title' => 'Draft Quiz',
            'sequence' => 2,
            'is_published' => false,
            'due_at' => now()->subDay(),
        ]);
        DB::table('lms_activity')->insert([
            'id_lms_section' => $sectionId,
            'activity_type' => 'content',
            'title' => 'Deleted Content',
            'sequence' => 3,
            'is_published' => true,
            'due_at' => now()->addDays(2),
            'deleted_at' => now(),
        ]);

        $assignmentId = DB::table('lms_assignment')->insertGetId([
            'id_lms_activity' => $assignmentActivityId,
        ]);
        DB::table('lms_submission')->insert([
            'id_lms_assignment' => $assignmentId,
            'id_lms_course_member' => $firstParticipantMemberId,
            'status' => 'submitted',
            'submitted_at' => now()->subHour(),
            'created_at' => now()->subHours(2),
        ]);
        $quizId = DB::table('lms_quiz')->insertGetId([
            'id_lms_activity' => $quizActivityId,
        ]);
        $quizVersionId = DB::table('lms_quiz_version')->insertGetId([
            'id_lms_quiz' => $quizId,
            'version_no' => 1,
            'settings' => '{}',
            'published_by' => $primaryLecturerId,
            'published_at' => now()->subDays(2),
            'created_at' => now()->subDays(2),
            'updated_at' => now()->subDays(2),
        ]);
        DB::table('lms_quiz_attempt')->insert([
            'id_lms_quiz' => $quizId,
            'id_lms_quiz_version' => $quizVersionId,
            'id_lms_course_member' => $firstParticipantMemberId,
            'status' => 'grading',
            'started_at' => now()->subHours(2),
            'submitted_at' => now()->subHour(),
            'created_at' => now()->subHours(2),
        ]);
        DB::table('lms_announcement')->insert([
            'id_lms_course_offering' => $offeringId,
            'title' => 'Expired Announcement',
            'body' => 'Calendar normalization fixture.',
            'publish_at' => now()->subDays(2),
            'expire_at' => now()->subDay(),
            'is_published' => true,
            'created_by' => $primaryLecturerId,
        ]);

        $emptyClass = DB::table('vw_lms_lecturer_classes')
            ->where('lecturer_iam_user_id', $primaryLecturerId)
            ->where('id_lms_course_offering', $emptyOfferingId)
            ->sole();
        self::assertSame(0, (int) $emptyClass->participant_count);
        self::assertSame(0, DB::table('vw_lms_course_participant_summary')
            ->where('id_lms_course_offering', $emptyOfferingId)
            ->count());

        $classes = DB::table('vw_lms_lecturer_classes')
            ->where('id_lms_course_offering', $offeringId)
            ->orderBy('lecturer_iam_user_id')
            ->get();
        self::assertCount(2, $classes, 'Team teaching must yield one class row per IAM actor and offering.');
        self::assertSame(1, $classes->where('lecturer_iam_user_id', $primaryLecturerId)->count());
        self::assertSame(2, (int) $classes->first()->participant_count);
        self::assertSame('50.00', (string) $classes->first()->average_progress);
        self::assertSame(1, (int) $classes->first()->section_count);
        self::assertSame(2, (int) $classes->first()->activity_count);
        self::assertSame(1, (int) $classes->first()->published_activity_count);
        self::assertSame(1, (int) $classes->first()->assignment_count);
        self::assertSame(1, (int) $classes->first()->quiz_count);
        self::assertSame(2, (int) $classes->first()->pending_grading_count);

        self::assertCount(2, DB::table('vw_lms_course_participant_summary')
            ->where('id_lms_course_offering', $offeringId)
            ->get());

        $queue = DB::table('vw_lms_lecturer_grading_queue')
            ->where('lecturer_iam_user_id', $primaryLecturerId)
            ->where('id_lms_course_offering', $offeringId)
            ->orderBy('assessment_type')
            ->get();
        self::assertCount(2, $queue);
        self::assertSame(1, (int) $queue->firstWhere('assessment_type', 'assignment')->pending_count);
        self::assertSame(1, (int) $queue->firstWhere('assessment_type', 'quiz')->pending_count);

        $calendar = DB::table('vw_lms_lecturer_calendar')
            ->where('lecturer_iam_user_id', $primaryLecturerId)
            ->where('id_lms_course_offering', $offeringId)
            ->where('source_type', 'lms_activity')
            ->get();
        self::assertCount(2, $calendar);
        self::assertTrue($calendar->contains(static fn ($event): bool => Carbon::parse($event->start_at)->isPast()));
        self::assertTrue($calendar->contains(static fn ($event): bool => Carbon::parse($event->start_at)->isFuture()));
        self::assertTrue($calendar->contains(static fn ($event): bool => (bool) $event->is_published));
        self::assertTrue($calendar->contains(static fn ($event): bool => ! (bool) $event->is_published));
        self::assertSame('published', $calendar->firstWhere('source_id', $assignmentActivityId)->status);
        self::assertSame('draft', $calendar->firstWhere('source_id', $quizActivityId)->status);

        $announcement = DB::table('vw_lms_lecturer_calendar')
            ->where('lecturer_iam_user_id', $primaryLecturerId)
            ->where('id_lms_course_offering', $offeringId)
            ->where('source_type', 'lms_announcement')
            ->sole();
        self::assertSame('announcement_publish', $announcement->event_type);
        self::assertSame('expired', $announcement->status);

        self::assertSame(1, DB::table('vw_lms_course_workspace_summary')
            ->where('lecturer_iam_user_id', $primaryLecturerId)
            ->where('id_lms_course_offering', $offeringId)
            ->count());
    }

    public function test_views_exclude_soft_deleted_roots_and_have_no_actor_offering_duplicates(): void
    {
        self::assertSame(0, DB::table('vw_lms_lecturer_classes')
            ->select(['lecturer_iam_user_id', 'id_lms_course_offering'])
            ->groupBy('lecturer_iam_user_id', 'id_lms_course_offering')
            ->havingRaw('count(*) > 1')
            ->count());
        self::assertSame(0, DB::table('vw_lms_course_workspace_summary')
            ->select(['lecturer_iam_user_id', 'id_lms_course_offering'])
            ->groupBy('lecturer_iam_user_id', 'id_lms_course_offering')
            ->havingRaw('count(*) > 1')
            ->count());
        self::assertFalse(DB::table('vw_lms_lecturer_classes as view')
            ->join('lms_course_member as member', 'member.id', '=', 'view.lecturer_course_member_id')
            ->whereNotNull('member.deleted_at')
            ->exists());
        self::assertFalse(DB::table('vw_lms_course_participant_summary as view')
            ->join('lms_course_member as member', 'member.id', '=', 'view.id_lms_course_member')
            ->whereNotNull('member.deleted_at')
            ->exists());
    }
}
