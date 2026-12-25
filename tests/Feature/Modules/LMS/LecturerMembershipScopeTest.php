<?php

namespace Tests\Feature\Modules\LMS;

use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\LMS\Application\Actions\Workflow\SyncLecturerMembershipFromAcademicAction;
use App\Modules\LMS\Application\Queries\Instructor\LecturerOfferingScope;
use App\Modules\LMS\Application\Services\Learning\LmsTeachingAccessService;
use App\Modules\LMS\Domain\Policies\Learning\LmsCourseOfferingPolicy;
use App\Modules\LMS\Infrastructure\Eloquent\Learning\LmsCourseOffering;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class LecturerMembershipScopeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_single_academic_lecturer_is_created_as_instructor(): void
    {
        [$offering, , $lecturer] = $this->offeringAndMappedLecturer();

        $result = $this->app->make(SyncLecturerMembershipFromAcademicAction::class)
            ->execute($offering->id);

        self::assertGreaterThanOrEqual(1, $result['total']);
        self::assertSame('instructor', DB::table('lms_course_member')
            ->where('id_jadwal_kelas_dosen', $lecturer->academic_teaching_id)
            ->whereNull('deleted_at')
            ->value('member_role'));
        self::assertSame('academic_teaching', DB::table('lms_course_member')
            ->where('id_jadwal_kelas_dosen', $lecturer->academic_teaching_id)
            ->whereNull('deleted_at')
            ->value('enrollment_source'));
    }

    public function test_academic_sync_is_idempotent_supports_team_teaching_and_preserves_roles(): void
    {
        [$offering, $scheduleId, $firstLecturer] = $this->offeringAndMappedLecturer();
        $secondLecturer = DB::table('iam_users_mapping as mapping')
            ->join('iam_users as iam_user', 'iam_user.id', '=', 'mapping.id_iam_users')
            ->whereNotNull('mapping.id_dosen_staff')
            ->where('mapping.id_dosen_staff', '<>', $firstLecturer->id_dosen_staff)
            ->where('iam_user.status', 'active')
            ->whereNull('iam_user.deleted_at')
            ->whereNotExists(function ($query) use ($scheduleId): void {
                $query->selectRaw('1')
                    ->from('jadwal_kelas_dosen as existing_teaching')
                    ->whereColumn('existing_teaching.id_dosen', 'mapping.id_dosen_staff')
                    ->where('existing_teaching.id_jadwal_kelas_matkul', $scheduleId);
            })
            ->first(['mapping.id_dosen_staff', 'mapping.id_iam_users']);

        if ($secondLecturer === null) {
            self::markTestSkipped('Tidak tersedia lecturer IAM kedua untuk fixture team teaching.');
        }

        $teamTeachingId = DB::table('jadwal_kelas_dosen')->insertGetId([
            'id_jadwal_kelas_matkul' => $scheduleId,
            'id_dosen' => $secondLecturer->id_dosen_staff,
            'is_primary' => false,
            'is_upload' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('lms_course_member')->insert([
            'id_lms_course_offering' => $offering->id,
            'id_iam_user' => $firstLecturer->id_iam_users,
            'member_role' => 'assistant',
            'enrollment_source' => 'manual',
            'enrolled_at' => now(),
            'status' => 'active',
            'progress_percentage' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $participantCount = DB::table('lms_course_member')
            ->where('id_lms_course_offering', $offering->id)
            ->where('member_role', 'participant')
            ->whereNull('deleted_at')
            ->count();
        $userCount = DB::table('iam_users')->count();

        $action = $this->app->make(SyncLecturerMembershipFromAcademicAction::class);
        $first = $action->execute($offering->id);

        self::assertGreaterThanOrEqual(2, $first['total']);
        self::assertSame('assistant', DB::table('lms_course_member')
            ->where('id_jadwal_kelas_dosen', $firstLecturer->academic_teaching_id)
            ->value('member_role'));
        self::assertSame('instructor', DB::table('lms_course_member')
            ->where('id_jadwal_kelas_dosen', $teamTeachingId)
            ->value('member_role'));

        $second = $action->execute($offering->id);
        self::assertSame(0, $second['inserted']);
        self::assertSame(0, $second['updated']);

        DB::table('jadwal_kelas_dosen')->where('id', $teamTeachingId)->update([
            'deleted_at' => now(),
            'updated_at' => now(),
        ]);
        $deletedSource = $action->execute($offering->id);
        self::assertGreaterThanOrEqual(1, $deletedSource['deactivated']);
        self::assertSame('withdrawn', DB::table('lms_course_member')
            ->where('id_jadwal_kelas_dosen', $teamTeachingId)
            ->value('status'));

        self::assertSame($participantCount, DB::table('lms_course_member')
            ->where('id_lms_course_offering', $offering->id)
            ->where('member_role', 'participant')
            ->whereNull('deleted_at')
            ->count());
        self::assertSame($userCount, DB::table('iam_users')->count());
    }

    public function test_missing_iam_mapping_is_reported_without_creating_a_user(): void
    {
        $academicTeaching = DB::table('jadwal_kelas_dosen as teaching')
            ->leftJoin('iam_users_mapping as mapping', 'mapping.id_dosen_staff', '=', 'teaching.id_dosen')
            ->whereNull('teaching.deleted_at')
            ->whereNull('mapping.id')
            ->whereNotNull('teaching.id_jadwal_kelas_matkul')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('lms_course_offering as linked_offering')
                    ->whereColumn('linked_offering.id_jadwal_kelas_matkul', 'teaching.id_jadwal_kelas_matkul')
                    ->whereNull('linked_offering.deleted_at');
            })
            ->first(['teaching.id', 'teaching.id_jadwal_kelas_matkul']);
        if ($academicTeaching === null) {
            self::markTestSkipped('Tidak tersedia academic teaching assignment tanpa IAM mapping.');
        }

        $offering = $this->attachOfferingToSchedule((int) $academicTeaching->id_jadwal_kelas_matkul);
        $before = DB::table('iam_users')->count();
        $result = $this->app->make(SyncLecturerMembershipFromAcademicAction::class)
            ->execute($offering->id);

        self::assertContains((int) $academicTeaching->id, array_column(
            $result['unresolved_assignments'],
            'academic_teaching_id',
        ));
        self::assertSame($before, DB::table('iam_users')->count());
    }

    public function test_actor_scope_and_policy_allow_own_offering_only_while_operator_remains_privileged(): void
    {
        $membership = DB::table('lms_course_member as member')
            ->join('iam_users as iam_user', 'iam_user.id', '=', 'member.id_iam_user')
            ->whereIn('member.member_role', ['owner', 'instructor', 'assistant'])
            ->where('member.status', 'active')
            ->whereNull('member.deleted_at')
            ->whereNull('iam_user.deleted_at')
            ->where('iam_user.status', 'active')
            ->where('iam_user.is_system', false)
            ->first(['member.id_iam_user', 'member.id_lms_course_offering']);
        if ($membership === null) {
            self::markTestSkipped('Tidak tersedia membership pengajar aktif.');
        }

        $otherOffering = LmsCourseOffering::query()
            ->whereKeyNot($membership->id_lms_course_offering)
            ->whereNotIn('id', DB::table('lms_course_member')
                ->where('id_iam_user', $membership->id_iam_user)
                ->whereIn('member_role', ['owner', 'instructor', 'assistant'])
                ->where('status', 'active')
                ->whereNull('deleted_at')
                ->select('id_lms_course_offering'))
            ->first();
        if (! $otherOffering instanceof LmsCourseOffering) {
            self::markTestSkipped('Tidak tersedia offering lain untuk negative scope test.');
        }

        $actor = IamUsers::query()->findOrFail($membership->id_iam_user);
        $ownOffering = LmsCourseOffering::query()->findOrFail($membership->id_lms_course_offering);
        $actorIdentifier = (string) $actor->getAuthIdentifier();
        $scope = $this->app->make(LecturerOfferingScope::class);
        $access = $this->app->make(LmsTeachingAccessService::class);
        $policy = $this->app->make(LmsCourseOfferingPolicy::class);

        self::assertTrue($scope->contains($actorIdentifier, $ownOffering->id));
        self::assertFalse($scope->contains($actorIdentifier, $otherOffering->id));
        self::assertTrue($policy->view($actor, $ownOffering));
        self::assertFalse($policy->view($actor, $otherOffering));

        $this->expectException(AuthorizationException::class);
        $access->authorize($actorIdentifier, $otherOffering->id);
    }

    public function test_actor_without_membership_is_forbidden_and_existing_operator_role_is_privileged(): void
    {
        $offering = LmsCourseOffering::query()->firstOrFail();
        $actorWithoutMembership = IamUsers::query()
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->where('is_system', false)
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('lms_course_member as teaching')
                    ->whereColumn('teaching.id_iam_user', 'iam_users.id')
                    ->whereIn('teaching.member_role', ['owner', 'instructor', 'assistant'])
                    ->where('teaching.status', 'active')
                    ->whereNull('teaching.deleted_at');
            })
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('iam_user_roles as user_role')
                    ->join('iam_roles as role', 'role.id', '=', 'user_role.id_iam_roles')
                    ->whereColumn('user_role.id_iam_users', 'iam_users.id')
                    ->whereIn('role.code', [
                        'super_admin',
                        'academic_admin',
                        'operator',
                        'faculty_operator',
                        'study_program_operator',
                    ]);
            })
            ->first();
        if (! $actorWithoutMembership instanceof IamUsers) {
            self::markTestSkipped('Tidak tersedia actor aktif tanpa teaching membership.');
        }

        $access = $this->app->make(LmsTeachingAccessService::class);
        try {
            $access->authorize((string) $actorWithoutMembership->getAuthIdentifier(), $offering->id);
            self::fail('Actor tanpa membership seharusnya ditolak.');
        } catch (AuthorizationException) {
            self::assertTrue(true);
        }

        $operatorId = DB::table('iam_user_roles as user_role')
            ->join('iam_roles as role', 'role.id', '=', 'user_role.id_iam_roles')
            ->join('iam_users as iam_user', 'iam_user.id', '=', 'user_role.id_iam_users')
            ->where('role.code', 'operator')
            ->where('iam_user.status', 'active')
            ->whereNull('iam_user.deleted_at')
            ->value('iam_user.id');
        if ($operatorId === null) {
            self::markTestSkipped('Tidak tersedia actor operator aktif.');
        }

        $operator = IamUsers::query()->findOrFail($operatorId);
        self::assertTrue($access->isPrivileged((string) $operator->getAuthIdentifier()));
        self::assertSame((int) $operatorId, $access->authorize(
            (string) $operator->getAuthIdentifier(),
            $offering->id,
        ));
    }

    /** @return array{LmsCourseOffering, int, object} */
    private function offeringAndMappedLecturer(): array
    {
        $lecturer = DB::table('jadwal_kelas_dosen as teaching')
            ->join('iam_users_mapping as mapping', 'mapping.id_dosen_staff', '=', 'teaching.id_dosen')
            ->join('iam_users as iam_user', 'iam_user.id', '=', 'mapping.id_iam_users')
            ->whereNull('teaching.deleted_at')
            ->whereNotNull('teaching.id_jadwal_kelas_matkul')
            ->whereRaw('(select count(*) from jadwal_kelas_dosen single_teaching where single_teaching.id_jadwal_kelas_matkul = teaching.id_jadwal_kelas_matkul and single_teaching.deleted_at is null) = 1')
            ->where('iam_user.status', 'active')
            ->whereNull('iam_user.deleted_at')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('lms_course_offering as linked_offering')
                    ->whereColumn('linked_offering.id_jadwal_kelas_matkul', 'teaching.id_jadwal_kelas_matkul')
                    ->whereNull('linked_offering.deleted_at');
            })
            ->first([
                'teaching.id as academic_teaching_id',
                'teaching.id_jadwal_kelas_matkul',
                'mapping.id_dosen_staff',
                'mapping.id_iam_users',
            ]);
        if ($lecturer === null) {
            self::markTestSkipped('Tidak tersedia academic teaching fixture dengan IAM mapping.');
        }

        $offering = $this->attachOfferingToSchedule(
            (int) $lecturer->id_jadwal_kelas_matkul,
            (int) $lecturer->id_iam_users,
        );

        return [$offering, (int) $lecturer->id_jadwal_kelas_matkul, $lecturer];
    }

    private function attachOfferingToSchedule(int $scheduleId, ?int $excludedTeachingUserId = null): LmsCourseOffering
    {
        $offering = LmsCourseOffering::query()
            ->whereNull('id_jadwal_kelas_matkul')
            ->when($excludedTeachingUserId !== null, static fn ($query) => $query->whereNotExists(
                static function ($member) use ($excludedTeachingUserId): void {
                    $member->selectRaw('1')
                        ->from('lms_course_member as existing_member')
                        ->whereColumn('existing_member.id_lms_course_offering', 'lms_course_offering.id')
                        ->where('existing_member.id_iam_user', $excludedTeachingUserId)
                        ->whereIn('existing_member.member_role', ['owner', 'instructor', 'assistant'])
                        ->whereNull('existing_member.deleted_at');
                },
            ))
            ->first();
        if (! $offering instanceof LmsCourseOffering) {
            self::markTestSkipped('Tidak tersedia offering tanpa academic schedule untuk fixture.');
        }

        $offering->id_jadwal_kelas_matkul = $scheduleId;
        $offering->saveOrFail();

        return $offering->refresh();
    }
}
