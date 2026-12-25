<?php

namespace Tests\Feature\Akademik\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\IndexJadwalKelasMatkulRealisasiData;
use App\Modules\Akademik\Application\Queries\Jadwal\GetJadwalKelasMatkulRealisasiListQuery;
use App\Modules\Akademik\Application\Repositories\Jadwal\EloquentJadwalKelasMatkulRealisasiRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class JadwalKelasMatkulRealisasiRelationFilterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('jadwal_kelas_matkul_planning', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('id_jadwal_kelas_matkul');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('jadwal_kelas_matkul_realisasi', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('id_jadwal_kelas_matkul_planning');
            $table->date('tanggal')->nullable();
            $table->integer('id_matkul')->nullable();
            $table->integer('id_ruangan')->nullable();
            $table->integer('id_dosen_pengawas')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_it_filters_realisasi_by_jadwal_through_the_planning_relation(): void
    {
        DB::table('jadwal_kelas_matkul_planning')->insert([
            ['id' => 100, 'id_jadwal_kelas_matkul' => 32288],
            ['id' => 101, 'id_jadwal_kelas_matkul' => 99999],
        ]);
        DB::table('jadwal_kelas_matkul_realisasi')->insert([
            ['id' => 1, 'id_jadwal_kelas_matkul_planning' => 100, 'tanggal' => '2026-08-10'],
            ['id' => 2, 'id_jadwal_kelas_matkul_planning' => 100, 'tanggal' => '2026-08-17'],
            ['id' => 3, 'id_jadwal_kelas_matkul_planning' => 101, 'tanggal' => '2026-08-10'],
        ]);

        $result = (new GetJadwalKelasMatkulRealisasiListQuery(
            new EloquentJadwalKelasMatkulRealisasiRepository,
        ))->execute(new IndexJadwalKelasMatkulRealisasiData(
            filters: ['id_jadwal_kelas_matkul' => 32288],
            page: 1,
            perPage: 10,
            sortBy: 'id',
            sortDirection: 'desc',
        ));

        self::assertSame([2, 1], collect($result->items())->pluck('id')->all());
        self::assertSame(2, $result->total());
    }
}
