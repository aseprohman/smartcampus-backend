<?php

namespace Tests\Feature\Modules\LMS;

use App\Modules\LMS\Application\Queries\Instructor\GetInstructorDashboardQuery;
use App\Modules\LMS\Application\Queries\Instructor\GetInstructorExceptionsQuery;
use App\Modules\LMS\Application\Queries\Instructor\GetInstructorGradebookQuery;
use App\Modules\LMS\Application\Queries\Instructor\GetInstructorGradingQueueQuery;
use App\Modules\LMS\Application\Queries\Instructor\GetInstructorMonitoringQuery;
use App\Modules\LMS\Application\Queries\Instructor\GetInstructorParticipantTimelineQuery;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class LmsInstructorProjectionTest extends TestCase
{
    public function test_instructor_dashboard_and_grading_queue_are_executable_and_scoped(): void
    {
        $membership = DB::table('lms_course_member')
            ->whereIn('member_role', ['owner', 'instructor', 'assistant'])
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->first();

        if ($membership === null) {
            self::markTestSkipped('Tidak ada membership pengajar aktif pada database pengujian.');
        }

        $actorId = (string) $membership->id_iam_user;
        $allowedOfferingIds = DB::table('lms_course_member')
            ->where('id_iam_user', $membership->id_iam_user)
            ->whereIn('member_role', ['owner', 'instructor', 'assistant'])
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->pluck('id_lms_course_offering')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $dashboard = $this->app->make(GetInstructorDashboardQuery::class)->execute($actorId);
        $queue = $this->app->make(GetInstructorGradingQueueQuery::class)->execute(['per_page' => 10], $actorId);
        $monitoring = $this->app->make(GetInstructorMonitoringQuery::class)->execute(['per_page' => 10], $actorId);
        $exceptions = $this->app->make(GetInstructorExceptionsQuery::class)->execute(['per_page' => 10], $actorId);
        $gradebook = $this->app->make(GetInstructorGradebookQuery::class)->execute(
            $allowedOfferingIds[0],
            ['per_page' => 10],
            $actorId,
        );

        self::assertSame(['summary', 'actions', 'agenda', 'courses'], array_keys($dashboard));
        self::assertNotEmpty($allowedOfferingIds);
        self::assertEmpty(array_diff(
            array_column($dashboard['courses'], 'offering_id'),
            $allowedOfferingIds,
        ));
        self::assertEmpty(array_diff(
            array_map(static fn ($item): int => (int) $item->offering_id, $queue->items()),
            $allowedOfferingIds,
        ));
        self::assertSame(['summary', 'items', 'pagination'], array_keys($monitoring));
        self::assertSame(['summary', 'items', 'pagination'], array_keys($exceptions));
        self::assertSame(['context', 'summary', 'grade_items', 'participants', 'pagination'], array_keys($gradebook));
        self::assertEmpty(array_diff(array_column($monitoring['items'], 'offering_id'), $allowedOfferingIds));
        self::assertEmpty(array_diff(array_column($exceptions['items'], 'offering_id'), $allowedOfferingIds));
        self::assertSame($allowedOfferingIds[0], (int) $gradebook['context']['offering_id']);

        $participantId = DB::table('lms_course_member')
            ->where('id_lms_course_offering', $allowedOfferingIds[0])
            ->where('member_role', 'participant')
            ->whereNull('deleted_at')
            ->value('id');
        if ($participantId !== null) {
            $timeline = $this->app->make(GetInstructorParticipantTimelineQuery::class)->execute(
                $allowedOfferingIds[0],
                (int) $participantId,
                $actorId,
            );
            self::assertSame(['participant', 'summary', 'items'], array_keys($timeline));
            self::assertSame((int) $participantId, $timeline['participant']['member_id']);
        }
    }
}
