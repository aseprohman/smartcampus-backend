<?php

namespace Tests\Feature\Akademik\Jadwal;

use App\Core\Infrastructure\Database\DatabaseTransactionManager;
use App\Modules\Akademik\Application\DTO\Jadwal\GenerateTanggalPerkuliahanData;
use App\Modules\Akademik\Application\Services\Jadwal\TanggalPerkuliahanGenerator;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class TanggalPerkuliahanGeneratorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('m_hari', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('hari');
            $table->smallInteger('nomor_hari')->nullable();
            $table->softDeletes();
        });
        Schema::create('m_tahun_akademik', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->softDeletes();
        });
        Schema::create('jadwal_kelas_matkul', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('id_prodi')->nullable();
            $table->integer('id_prodi_kelas')->nullable();
            $table->integer('id_tahun_akademik')->nullable();
            $table->integer('id_hari')->nullable();
            $table->integer('id_matkul')->nullable();
            $table->integer('id_ruangan')->nullable();
            $table->smallInteger('sks')->nullable();
            $table->string('jam_start')->nullable();
            $table->string('jam_end')->nullable();
            $table->date('tgl_mulai')->nullable();
            $table->date('tgl_akhir')->nullable();
            $table->smallInteger('jml_pertemuan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('m_tgl_libur', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('tanggal');
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
        });
        Schema::create('system_config_params', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('config_key');
            $table->text('config_value')->nullable();
            $table->boolean('is_active')->default(true);
        });
        Schema::create('jadwal_kelas_matkul_planning', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('id_jadwal_kelas_matkul');
            $table->smallInteger('jadwal_ke');
            $table->date('tanggal');
            $table->integer('id_matkul')->nullable();
            $table->integer('id_ruangan')->nullable();
            $table->smallInteger('sks')->nullable();
            $table->string('jam_start')->nullable();
            $table->string('jam_end')->nullable();
            $table->boolean('is_approved')->default(false);
            $table->boolean('is_uts')->default(false);
            $table->boolean('is_uas')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        DB::table('system_config_params')->insert([
            ['config_key' => 'pertemuan_uts', 'config_value' => '8', 'is_active' => true],
            ['config_key' => 'pertemuan_uas', 'config_value' => '16', 'is_active' => true],
        ]);
        Schema::create('jadwal_kelas_matkul_realisasi', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('id_jadwal_kelas_matkul_planning');
            $table->date('tanggal');
            $table->integer('id_matkul')->nullable();
            $table->integer('id_ruangan')->nullable();
            $table->smallInteger('sks')->nullable();
            $table->string('jam_start')->nullable();
            $table->string('jam_end')->nullable();
            $table->boolean('is_uts')->default(false);
            $table->boolean('is_uas')->default(false);
            $table->boolean('is_online')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_it_generates_weekly_dates_and_skips_active_holidays(): void
    {
        DB::table('system_config_params')->where('config_key', 'pertemuan_uts')->update(['config_value' => '1']);
        DB::table('system_config_params')->where('config_key', 'pertemuan_uas')->update(['config_value' => '2']);
        DB::table('m_hari')->insert(['id' => 1, 'hari' => 'Senin', 'nomor_hari' => null]);
        DB::table('jadwal_kelas_matkul')->insert([
            'id' => 10,
            'id_prodi' => 7,
            'id_tahun_akademik' => 54,
            'id_hari' => 1,
            'tgl_mulai' => '2026-01-05',
            'tgl_akhir' => '2026-02-28',
            'jml_pertemuan' => 2,
        ]);
        DB::table('m_tgl_libur')->insert([
            'tanggal' => '2026-01-05',
            'is_active' => true,
        ]);

        $result = (new TanggalPerkuliahanGenerator(new DatabaseTransactionManager))->generate(
            new GenerateTanggalPerkuliahanData(10, null, null),
        );

        self::assertSame(1, $result['schedules']);
        self::assertSame(2, $result['meetings']);
        self::assertSame(1, $result['skipped_holidays']);

        self::assertSame(['2026-01-12', '2026-01-19'], DB::table('jadwal_kelas_matkul_planning')->orderBy('jadwal_ke')->pluck('tanggal')->all());
        self::assertSame(['2026-01-12', '2026-01-19'], DB::table('jadwal_kelas_matkul_realisasi')->orderBy('id')->pluck('tanggal')->all());
        $this->assertDatabaseHas('jadwal_kelas_matkul_planning', [
            'id_jadwal_kelas_matkul' => 10,
            'jadwal_ke' => 1,
            'is_uts' => true,
            'is_uas' => false,
        ]);
        $this->assertDatabaseHas('jadwal_kelas_matkul_planning', [
            'id_jadwal_kelas_matkul' => 10,
            'jadwal_ke' => 2,
            'is_uts' => false,
            'is_uas' => true,
        ]);
        $this->assertDatabaseHas('jadwal_kelas_matkul_realisasi', [
            'tanggal' => '2026-01-12',
            'is_uts' => true,
            'is_uas' => false,
        ]);
        $this->assertDatabaseHas('jadwal_kelas_matkul_realisasi', [
            'tanggal' => '2026-01-19',
            'is_uts' => false,
            'is_uas' => true,
        ]);
    }

    public function test_it_can_filter_by_prodi_and_tahun_akademik_together(): void
    {
        DB::table('m_hari')->insert(['id' => 2, 'hari' => 'Selasa', 'nomor_hari' => 2]);
        DB::table('jadwal_kelas_matkul')->insert([
            [
                'id' => 11,
                'id_prodi' => 7,
                'id_prodi_kelas' => 3,
                'id_tahun_akademik' => 54,
                'id_hari' => 2,
                'tgl_mulai' => '2026-01-05',
                'jml_pertemuan' => 1,
            ],
            [
                'id' => 12,
                'id_prodi' => 8,
                'id_prodi_kelas' => 4,
                'id_tahun_akademik' => 54,
                'id_hari' => 2,
                'tgl_mulai' => '2026-01-05',
                'jml_pertemuan' => 1,
            ],
        ]);

        $result = (new TanggalPerkuliahanGenerator(new DatabaseTransactionManager))->generate(
            new GenerateTanggalPerkuliahanData(null, 7, 54),
        );

        self::assertSame(1, $result['schedules']);
        $this->assertDatabaseHas('jadwal_kelas_matkul_planning', [
            'id_jadwal_kelas_matkul' => 11,
            'tanggal' => '2026-01-06',
        ]);
        $this->assertDatabaseMissing('jadwal_kelas_matkul_planning', ['id_jadwal_kelas_matkul' => 12]);
    }

    public function test_it_uses_academic_year_start_skips_holidays_and_ignores_end_date_limit(): void
    {
        DB::table('m_hari')->insert(['id' => 4, 'hari' => 'Senin', 'nomor_hari' => 1]);
        DB::table('m_tahun_akademik')->insert([
            'id' => 55,
            'start_date' => '2026-07-31',
            'end_date' => '2026-08-05',
        ]);
        DB::table('jadwal_kelas_matkul')->insert([
            'id' => 15,
            'id_tahun_akademik' => 55,
            'id_hari' => 4,
            'tgl_mulai' => null,
            'tgl_akhir' => null,
            'jml_pertemuan' => 2,
        ]);
        DB::table('m_tgl_libur')->insert([
            'tanggal' => '2026-08-03',
            'is_active' => true,
        ]);

        $result = (new TanggalPerkuliahanGenerator(new DatabaseTransactionManager))->generate(
            new GenerateTanggalPerkuliahanData(15, null, null),
        );

        self::assertSame(1, $result['schedules']);
        self::assertSame(2, $result['meetings']);
        self::assertSame(1, $result['skipped_holidays']);
        self::assertSame(
            ['2026-08-10', '2026-08-17'],
            DB::table('jadwal_kelas_matkul_planning')->orderBy('jadwal_ke')->pluck('tanggal')->all(),
        );
    }

    public function test_it_can_filter_by_prodi_kelas(): void
    {
        DB::table('m_hari')->insert(['id' => 3, 'hari' => 'Rabu', 'nomor_hari' => 3]);
        DB::table('jadwal_kelas_matkul')->insert([
            [
                'id' => 13,
                'id_prodi_kelas' => 3,
                'id_tahun_akademik' => 54,
                'id_hari' => 3,
                'tgl_mulai' => '2026-01-05',
                'jml_pertemuan' => 1,
            ],
            [
                'id' => 14,
                'id_prodi_kelas' => 4,
                'id_tahun_akademik' => 54,
                'id_hari' => 3,
                'tgl_mulai' => '2026-01-05',
                'jml_pertemuan' => 1,
            ],
        ]);

        $result = (new TanggalPerkuliahanGenerator(new DatabaseTransactionManager))->generate(
            new GenerateTanggalPerkuliahanData(null, null, 54, 3),
        );

        self::assertSame(1, $result['schedules']);
        $this->assertDatabaseHas('jadwal_kelas_matkul_planning', [
            'id_jadwal_kelas_matkul' => 13,
            'tanggal' => '2026-01-07',
        ]);
        $this->assertDatabaseMissing('jadwal_kelas_matkul_planning', ['id_jadwal_kelas_matkul' => 14]);
    }
}
