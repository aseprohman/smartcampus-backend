<?php

namespace Tests\Feature\Akademik\Dosen;

use App\Core\Infrastructure\Database\DatabaseTransactionManager;
use App\Modules\Akademik\Application\Actions\Dosen\CloneDosenSetingSksAction;
use App\Modules\Akademik\Application\Actions\Dosen\CreateDosenMatkulAction;
use App\Modules\Akademik\Application\DTO\Dosen\CloneDosenSetingSksData;
use App\Modules\Akademik\Application\DTO\Dosen\CreateDosenMatkulData;
use App\Modules\Akademik\Application\Services\Dosen\DosenMatkulMutationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class DosenBulkWorkflowTest extends TestCase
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

    public function test_pengampu_upserts_multiple_courses_once_without_duplicates(): void
    {
        $action = new CreateDosenMatkulAction(
            new DatabaseTransactionManager,
            new DosenMatkulMutationService,
        );

        $data = new CreateDosenMatkulData(dosenId: 10, matkulIds: [20, 21]);
        self::assertCount(2, $action->execute($data));
        self::assertCount(2, $action->execute($data));
        self::assertSame(2, DB::table('dosen_matkul')->count());
    }

    public function test_setting_sks_clone_upserts_source_rows_into_target_year(): void
    {
        DB::table('dosen_seting_sks')->insert([
            ['id' => 1, 'id_dosen' => 10, 'sks' => 12, 'id_tahun_akademik' => 100, 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => null],
            ['id' => 2, 'id_dosen' => 11, 'sks' => 16, 'id_tahun_akademik' => 100, 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => null],
            ['id' => 3, 'id_dosen' => 10, 'sks' => 8, 'id_tahun_akademik' => 101, 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => null],
        ]);

        $records = (new CloneDosenSetingSksAction(new DatabaseTransactionManager))->execute(
            new CloneDosenSetingSksData(sourceTahunAkademikId: 100, targetTahunAkademikId: 101),
        );

        self::assertCount(2, $records);
        $this->assertDatabaseHas('dosen_seting_sks', [
            'id_dosen' => 10,
            'id_tahun_akademik' => 101,
            'sks' => 12,
        ]);
        $this->assertDatabaseHas('dosen_seting_sks', [
            'id_dosen' => 11,
            'id_tahun_akademik' => 101,
            'sks' => 16,
        ]);
        self::assertSame(2, DB::table('dosen_seting_sks')->where('id_tahun_akademik', 101)->count());
    }

    public function test_clone_route_has_specific_permission(): void
    {
        $route = Route::getRoutes()->getByName('akademik.dosen.seting-sks.clone');

        self::assertNotNull($route);
        self::assertContains('permission:akademik.dosen.seting_sks.clone', $route->gatherMiddleware());
    }

    private function createTables(): void
    {
        Schema::create('dosen_staff', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_hr_biodata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('m_matkul', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('kode')->nullable();
            $table->string('matkul')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('m_tahun_akademik', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('tahun_1')->nullable();
            $table->unsignedInteger('tahun_2')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('dosen_matkul', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_dosen');
            $table->unsignedInteger('id_matkul');
            $table->timestamps();
            $table->unique(['id_dosen', 'id_matkul']);
        });
        Schema::create('dosen_seting_sks', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_dosen');
            $table->unsignedInteger('sks')->nullable();
            $table->unsignedInteger('id_tahun_akademik');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['id_dosen', 'id_tahun_akademik']);
        });
    }

    private function seedReferences(): void
    {
        DB::table('dosen_staff')->insert([
            ['id' => 10, 'id_hr_biodata' => null, 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => null],
            ['id' => 11, 'id_hr_biodata' => null, 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => null],
        ]);
        DB::table('m_matkul')->insert([
            ['id' => 20, 'kode' => 'MK20', 'matkul' => 'Matkul 20', 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => null],
            ['id' => 21, 'kode' => 'MK21', 'matkul' => 'Matkul 21', 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => null],
        ]);
        DB::table('m_tahun_akademik')->insert([
            ['id' => 100, 'tahun_1' => 2025, 'tahun_2' => 2026, 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => null],
            ['id' => 101, 'tahun_1' => 2026, 'tahun_2' => 2027, 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => null],
        ]);
    }
}
