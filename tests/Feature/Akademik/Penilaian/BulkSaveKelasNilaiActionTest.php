<?php

namespace Tests\Feature\Akademik\Penilaian;

use App\Core\Infrastructure\Database\DatabaseTransactionManager;
use App\Modules\Akademik\Application\Actions\Penilaian\BulkSaveKelasNilaiAction;
use App\Modules\Akademik\Application\Actions\Penilaian\BulkSaveKelasNilaiCpmkCplAction;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class BulkSaveKelasNilaiActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createTables();
        $this->seedRecords();
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');

        parent::tearDown();
    }

    public function test_bulk_nilai_creates_and_updates_records_for_class_participants(): void
    {
        $action = new BulkSaveKelasNilaiAction(new DatabaseTransactionManager);

        $created = $action->execute(10, [[
            'id_krs_mahasiswa_matkul' => 100,
            'nilai' => 88.5,
            'grade' => 'A',
            'is_lulus' => true,
        ]]);

        self::assertCount(1, $created);
        $this->assertDatabaseHas('mahasiswa_nilai_matkul', [
            'id_mahasiswa' => 1,
            'id_tahun_akademik' => 20251,
            'id_matkul' => 20,
            'id_krs_mahasiswa_matkul' => 100,
            'nilai' => 88.5,
            'grade' => 'A',
            'is_lulus' => true,
        ]);

        $action->execute(10, [[
            'id_krs_mahasiswa_matkul' => 100,
            'nilai' => 91,
        ]]);

        self::assertSame(
            1,
            DB::table('mahasiswa_nilai_matkul')
                ->where('id_krs_mahasiswa_matkul', 100)
                ->count(),
        );
        $this->assertDatabaseHas('mahasiswa_nilai_matkul', [
            'id_krs_mahasiswa_matkul' => 100,
            'nilai' => 91,
            'grade' => 'A',
        ]);
    }

    public function test_bulk_nilai_rejects_participant_from_another_class(): void
    {
        $this->expectException(ValidationException::class);

        (new BulkSaveKelasNilaiAction(new DatabaseTransactionManager))->execute(10, [[
            'id_krs_mahasiswa_matkul' => 200,
            'nilai' => 80,
        ]]);
    }

    public function test_bulk_cpmk_cpl_upserts_detail_for_matching_student_and_course(): void
    {
        $action = new BulkSaveKelasNilaiCpmkCplAction(new DatabaseTransactionManager);

        $action->execute(10, [[
            'id_mahasiswa' => 1,
            'id_obe_cpmk_cpl' => 500,
            'nilai' => 86,
            'is_final' => true,
        ]]);
        $action->execute(10, [[
            'id_mahasiswa' => 1,
            'id_obe_cpmk_cpl' => 500,
            'nilai' => 90,
            'is_final' => true,
        ]]);

        self::assertSame(
            1,
            DB::table('mahasiswa_nilai_cpmk_cpl')
                ->where('id_mahasiswa', 1)
                ->where('id_obe_cpmk_cpl', 500)
                ->count(),
        );
        $this->assertDatabaseHas('mahasiswa_nilai_cpmk_cpl', [
            'id_mahasiswa' => 1,
            'id_tahun_akademik' => 20251,
            'id_matkul' => 20,
            'id_obe_cpmk_cpl' => 500,
            'nilai' => 90,
            'is_final' => true,
        ]);
    }

    public function test_bulk_cpmk_cpl_rejects_mapping_from_another_course(): void
    {
        $this->expectException(ValidationException::class);

        (new BulkSaveKelasNilaiCpmkCplAction(new DatabaseTransactionManager))->execute(10, [[
            'id_mahasiswa' => 1,
            'id_obe_cpmk_cpl' => 600,
            'nilai' => 75,
        ]]);
    }

    private function createTables(): void
    {
        Schema::create('jadwal_kelas_matkul', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_tahun_akademik');
            $table->unsignedInteger('id_matkul');
            $table->unsignedSmallInteger('semester')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('krs_mahasiswa', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_mahasiswa');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('krs_mahasiswa_matkul', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_krs_mahasiswa');
            $table->unsignedInteger('id_jadwal_kelas_matkul');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('mahasiswa_nilai_matkul', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_mahasiswa');
            $table->unsignedInteger('id_tahun_akademik');
            $table->unsignedInteger('id_matkul');
            $table->decimal('nilai')->nullable();
            $table->decimal('bobot')->default(0);
            $table->string('grade', 3)->default('');
            $table->boolean('is_lulus')->default(false);
            $table->boolean('is_publish')->default(false);
            $table->boolean('is_final')->default(false);
            $table->unsignedSmallInteger('semester')->nullable();
            $table->unsignedInteger('id_krs_mahasiswa_matkul')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('m_kurikulum_matkul', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_matkul');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('obe_cpmk', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_kurikulum_matkul');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('obe_cpmk_cpl', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_obe_cpmk');
            $table->timestamps();
        });
        Schema::create('mahasiswa_nilai_cpmk_cpl', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_mahasiswa');
            $table->unsignedInteger('id_tahun_akademik');
            $table->unsignedInteger('id_matkul');
            $table->unsignedInteger('id_obe_cpmk_cpl')->nullable();
            $table->unsignedInteger('id_obe_sub_cpmk')->nullable();
            $table->decimal('nilai')->nullable();
            $table->boolean('is_final')->default(false);
            $table->json('info')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    private function seedRecords(): void
    {
        $now = now();
        $timestamps = ['created_at' => $now, 'updated_at' => $now, 'deleted_at' => null];

        DB::table('jadwal_kelas_matkul')->insert([
            array_merge($timestamps, ['id' => 10, 'id_tahun_akademik' => 20251, 'id_matkul' => 20, 'semester' => 1]),
            array_merge($timestamps, ['id' => 11, 'id_tahun_akademik' => 20251, 'id_matkul' => 20, 'semester' => 1]),
        ]);
        DB::table('krs_mahasiswa')->insert([
            array_merge($timestamps, ['id' => 1, 'id_mahasiswa' => 1]),
            array_merge($timestamps, ['id' => 2, 'id_mahasiswa' => 2]),
        ]);
        DB::table('krs_mahasiswa_matkul')->insert([
            array_merge($timestamps, ['id' => 100, 'id_krs_mahasiswa' => 1, 'id_jadwal_kelas_matkul' => 10]),
            array_merge($timestamps, ['id' => 200, 'id_krs_mahasiswa' => 2, 'id_jadwal_kelas_matkul' => 11]),
        ]);
        DB::table('m_kurikulum_matkul')->insert([
            array_merge($timestamps, ['id' => 30, 'id_matkul' => 20]),
            array_merge($timestamps, ['id' => 31, 'id_matkul' => 21]),
        ]);
        DB::table('obe_cpmk')->insert([
            array_merge($timestamps, ['id' => 40, 'id_kurikulum_matkul' => 30]),
            array_merge($timestamps, ['id' => 41, 'id_kurikulum_matkul' => 31]),
        ]);
        DB::table('obe_cpmk_cpl')->insert([
            ['id' => 500, 'id_obe_cpmk' => 40, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 600, 'id_obe_cpmk' => 41, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }
}
