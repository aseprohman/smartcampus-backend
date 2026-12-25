<?php

namespace Tests\Feature\Mahasiswa;

use App\Core\Infrastructure\Database\DatabaseTransactionManager;
use App\Modules\Mahasiswa\Application\Actions\SelfService\AddStudentStudyPlanCoursesAction;
use App\Modules\Mahasiswa\Application\Actions\SelfService\CreateStudentStudyPlanAction;
use App\Modules\Mahasiswa\Application\Actions\SelfService\DeleteStudentStudyPlanCourseAction;
use App\Modules\Mahasiswa\Application\Services\SelfService\ResolveStudentAdvisorService;
use App\Modules\Mahasiswa\Application\Services\SelfService\StudentStudyPlanAccessService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class StudentStudyPlanAccessServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        $this->createTables();
        DB::table('mahasiswa')->insert(['id' => 1, 'nim' => 'M001', 'id_prodi' => 10]);
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');
        parent::tearDown();
    }

    public function test_it_reports_all_three_blocking_conditions(): void
    {
        DB::table('vw_resume_flag_kartu')->insert(['nim' => 'M001', 'false_krs' => 1]);

        $access = $this->accessService()->resolve(1, 55);

        self::assertFalse($access['allowed']);
        self::assertSame([
            'advisor_assigned' => false,
            'agenda_open' => false,
            'krs_eligible' => false,
        ], $access['conditions']);
        self::assertCount(3, $access['reasons']);
    }

    public function test_it_allows_krs_when_advisor_window_and_financial_eligibility_are_available(): void
    {
        DB::table('dosen_perwalian')->insert(['id' => 1, 'id_mahasiswa' => 1, 'id_dosen' => 10]);
        DB::table('kalender_akademik')->insert([
            'id' => 1,
            'id_tahun_akademik' => 55,
            'id_agenda_akademik' => 5,
            'periode_start' => today()->subDay()->toDateString(),
            'periode_end' => today()->addDay()->toDateString(),
        ]);
        DB::table('vw_resume_flag_kartu')->insert(['nim' => 'M001', 'false_krs' => 0]);

        $access = $this->accessService()->resolve(1, 55);

        self::assertTrue($access['allowed']);
        self::assertSame([], $access['reasons']);
    }

    public function test_manual_krs_unlock_matches_operator_eligibility_rule(): void
    {
        DB::table('vw_resume_flag_kartu')->insert(['nim' => 'M001', 'false_krs' => 2]);
        DB::table('unlocker_flag')->insert([
            'id' => 1,
            'id_mahasiswa' => 1,
            'id_tahun_akademik' => 55,
            'event_type' => 'KRS',
        ]);

        $access = $this->accessService()->resolve(1, 55);

        self::assertTrue($access['conditions']['krs_eligible']);
    }

    public function test_student_can_create_draft_krs_and_add_draft_courses(): void
    {
        $this->seedOpenAccess();
        DB::table('jadwal_kelas_matkul')->insert([
            'id' => 101,
            'id_prodi' => 10,
            'id_tahun_akademik' => 55,
            'id_matkul' => 501,
            'sks' => 3,
        ]);
        $access = $this->accessService();
        $transactions = new DatabaseTransactionManager;

        $studyPlan = (new CreateStudentStudyPlanAction($transactions, $access))->execute(1, 55);
        $courses = (new AddStudentStudyPlanCoursesAction($transactions, $access))->execute(1, 55, [101]);

        self::assertSame('draft', $studyPlan->status);
        self::assertNull($studyPlan->is_approve);
        self::assertCount(1, $courses);
        $this->assertDatabaseHas('krs_mahasiswa_matkul', [
            'id_krs_mahasiswa' => $studyPlan->id,
            'id_jadwal_kelas_matkul' => 101,
            'status' => 'draft',
            'is_approve' => null,
        ]);
    }

    public function test_student_can_delete_an_unapproved_course_but_not_an_advisor_approved_course(): void
    {
        $this->seedOpenAccess();
        DB::table('krs_mahasiswa')->insert([
            'id' => 1,
            'id_prodi' => 10,
            'id_mahasiswa' => 1,
            'id_tahun_akademik' => 55,
            'status' => 'draft',
        ]);
        DB::table('krs_mahasiswa_matkul')->insert([
            ['id' => 11, 'id_krs_mahasiswa' => 1, 'id_matkul' => 501, 'sks' => 3, 'id_jadwal_kelas_matkul' => 101, 'status' => 'draft', 'is_approve' => null],
            ['id' => 12, 'id_krs_mahasiswa' => 1, 'id_matkul' => 502, 'sks' => 3, 'id_jadwal_kelas_matkul' => 102, 'status' => 'approved', 'is_approve' => true],
        ]);
        $action = new DeleteStudentStudyPlanCourseAction(new DatabaseTransactionManager);

        $action->execute(1, 55, 11);

        $this->assertSoftDeleted('krs_mahasiswa_matkul', ['id' => 11]);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $action->execute(1, 55, 12);
    }

    private function seedOpenAccess(): void
    {
        DB::table('dosen_perwalian')->insert(['id' => 1, 'id_mahasiswa' => 1, 'id_dosen' => 10]);
        DB::table('kalender_akademik')->insert([
            'id' => 1,
            'id_tahun_akademik' => 55,
            'id_agenda_akademik' => 5,
            'periode_start' => today()->subDay()->toDateString(),
            'periode_end' => today()->addDay()->toDateString(),
        ]);
        DB::table('vw_resume_flag_kartu')->insert(['nim' => 'M001', 'false_krs' => 0]);
    }

    public function test_legacy_mahasiswa_advisor_is_used_when_assignment_history_is_missing(): void
    {
        DB::table('mahasiswa')->where('id', 1)->update(['id_dosen_wali' => 254]);

        $access = $this->accessService()->resolve(1, 55);

        self::assertTrue($access['conditions']['advisor_assigned']);
    }

    private function accessService(): StudentStudyPlanAccessService
    {
        return new StudentStudyPlanAccessService(new ResolveStudentAdvisorService);
    }

    private function createTables(): void
    {
        Schema::create('mahasiswa', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nim')->nullable();
            $table->unsignedInteger('id_prodi')->nullable();
            $table->unsignedInteger('id_dosen_wali')->nullable();
            $table->softDeletes();
        });
        Schema::create('dosen_perwalian', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_mahasiswa');
            $table->unsignedInteger('id_dosen');
            $table->softDeletes();
        });
        Schema::create('kalender_akademik', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_tahun_akademik');
            $table->unsignedInteger('id_agenda_akademik');
            $table->date('periode_start');
            $table->date('periode_end');
            $table->softDeletes();
        });
        Schema::create('vw_resume_flag_kartu', function (Blueprint $table): void {
            $table->string('nim');
            $table->integer('false_krs')->default(0);
        });
        Schema::create('unlocker_flag', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_mahasiswa');
            $table->unsignedInteger('id_tahun_akademik');
            $table->string('event_type');
            $table->softDeletes();
        });
        Schema::create('jadwal_kelas_matkul', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_prodi');
            $table->unsignedInteger('id_tahun_akademik');
            $table->unsignedInteger('id_matkul');
            $table->unsignedInteger('sks');
            $table->softDeletes();
        });
        Schema::create('krs_mahasiswa', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_prodi');
            $table->unsignedInteger('id_mahasiswa');
            $table->unsignedInteger('id_tahun_akademik');
            $table->boolean('is_approve')->nullable();
            $table->boolean('is_mbkm')->nullable();
            $table->string('status')->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamp('tgl_approve')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('krs_mahasiswa_matkul', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_krs_mahasiswa');
            $table->unsignedInteger('id_matkul');
            $table->unsignedInteger('sks');
            $table->unsignedInteger('id_jadwal_kelas_matkul');
            $table->boolean('is_upload')->nullable();
            $table->boolean('is_approve')->nullable();
            $table->boolean('is_mbkm')->nullable();
            $table->string('status')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['id_krs_mahasiswa', 'id_matkul', 'id_jadwal_kelas_matkul']);
        });
    }
}
