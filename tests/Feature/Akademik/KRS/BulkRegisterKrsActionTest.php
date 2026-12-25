<?php

namespace Tests\Feature\Akademik\KRS;

use App\Core\Infrastructure\Database\DatabaseTransactionManager;
use App\Modules\Akademik\Application\Actions\KRS\BulkRegisterKrsAction;
use App\Modules\Akademik\Application\DTO\KRS\BulkRegisterKrsData;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class BulkRegisterKrsActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createTables();
        $this->seedReferences();
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');
        parent::tearDown();
    }

    public function test_it_creates_one_parent_per_student_and_children_from_each_schedule(): void
    {
        $records = $this->action()->execute(new BulkRegisterKrsData(
            mahasiswaIds: [1],
            jadwalKelasMatkulIds: [101, 102],
        ));

        $repeatedRecords = $this->action()->execute(new BulkRegisterKrsData(
            mahasiswaIds: [1],
            jadwalKelasMatkulIds: [101, 102],
        ));

        self::assertCount(2, $records);
        self::assertCount(2, $repeatedRecords);
        self::assertSame(1, DB::table('krs_mahasiswa')->count());
        self::assertSame(2, DB::table('krs_mahasiswa_matkul')->count());
        $this->assertDatabaseHas('krs_mahasiswa', [
            'id_mahasiswa' => 1,
            'id_prodi' => 10,
            'id_tahun_akademik' => 20251,
        ]);
        $this->assertDatabaseHas('krs_mahasiswa_matkul', [
            'id_jadwal_kelas_matkul' => 101,
            'id_matkul' => 501,
            'sks' => 3,
        ]);
        $this->assertDatabaseHas('krs_mahasiswa_matkul', [
            'id_jadwal_kelas_matkul' => 102,
            'id_matkul' => 502,
            'sks' => 2,
        ]);
    }

    public function test_it_rejects_schedules_from_different_academic_years_without_writes(): void
    {
        DB::table('jadwal_kelas_matkul')->where('id', 102)->update(['id_tahun_akademik' => 20252]);

        try {
            $this->action()->execute(new BulkRegisterKrsData(
                mahasiswaIds: [1],
                jadwalKelasMatkulIds: [101, 102],
            ));
            self::fail('ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('id_jadwal_kelas_matkul', $exception->errors());
        }

        self::assertSame(0, DB::table('krs_mahasiswa')->count());
        self::assertSame(0, DB::table('krs_mahasiswa_matkul')->count());
    }

    private function action(): BulkRegisterKrsAction
    {
        return new BulkRegisterKrsAction(new DatabaseTransactionManager);
    }

    private function createTables(): void
    {
        Schema::create('mahasiswa', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_prodi');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('m_matkul', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('kode')->nullable();
            $table->string('nama_matkul_ind')->nullable();
            $table->integer('sks_teori')->default(0);
            $table->integer('sks_praktikum')->default(0);
            $table->integer('sks_praktikum_lapangan')->default(0);
            $table->integer('sks_simulasi')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('jadwal_kelas_matkul', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_tahun_akademik');
            $table->unsignedInteger('id_matkul');
            $table->integer('sks');
            $table->string('kelas')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('krs_mahasiswa', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_prodi');
            $table->unsignedInteger('id_mahasiswa');
            $table->unsignedInteger('id_tahun_akademik');
            $table->string('status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('krs_mahasiswa_matkul', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_krs_mahasiswa');
            $table->unsignedInteger('id_matkul');
            $table->integer('sks');
            $table->unsignedInteger('id_jadwal_kelas_matkul');
            $table->boolean('is_upload')->default(false);
            $table->boolean('is_mbkm')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['id_krs_mahasiswa', 'id_matkul', 'id_jadwal_kelas_matkul']);
        });
        Schema::create('jadwal_kelas_dosen', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_jadwal_kelas_matkul');
            $table->unsignedInteger('id_dosen')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    private function seedReferences(): void
    {
        DB::table('mahasiswa')->insert([
            'id' => 1,
            'id_prodi' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('m_matkul')->insert([
            ['id' => 501, 'kode' => 'IF501', 'nama_matkul_ind' => 'Algoritma', 'sks_teori' => 3, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 502, 'kode' => 'IF502', 'nama_matkul_ind' => 'Basis Data', 'sks_teori' => 2, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('jadwal_kelas_matkul')->insert([
            ['id' => 101, 'id_tahun_akademik' => 20251, 'id_matkul' => 501, 'sks' => 3, 'kelas' => 'A', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 102, 'id_tahun_akademik' => 20251, 'id_matkul' => 502, 'sks' => 2, 'kelas' => 'B', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
