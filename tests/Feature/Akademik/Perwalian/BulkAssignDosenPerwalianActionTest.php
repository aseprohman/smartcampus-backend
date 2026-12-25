<?php

namespace Tests\Feature\Akademik\Perwalian;

use App\Core\Infrastructure\Database\DatabaseTransactionManager;
use App\Modules\Akademik\Application\Actions\Perwalian\BulkUpsertDosenPerwalianAction;
use App\Modules\Akademik\Application\DTO\Perwalian\BulkUpsertDosenPerwalianItemData;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class BulkAssignDosenPerwalianActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('mahasiswa', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_dosen_wali')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('dosen_perwalian', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_mahasiswa');
            $table->unsignedInteger('id_dosen');
            $table->unsignedInteger('id_tahun_akademik')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        DB::table('mahasiswa')->insert([
            ['id' => 1, 'id_dosen_wali' => null, 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => null],
            ['id' => 2, 'id_dosen_wali' => null, 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => null],
        ]);
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');

        parent::tearDown();
    }

    public function test_it_assigns_and_reassigns_selected_students_atomically(): void
    {
        $action = new BulkUpsertDosenPerwalianAction(new DatabaseTransactionManager);

        $created = $action->execute(new BulkUpsertDosenPerwalianItemData(
            dosenId: 10,
            mahasiswaIds: [1, 2],
        ));

        self::assertCount(2, $created);
        self::assertSame(2, DB::table('dosen_perwalian')->count());
        $this->assertDatabaseHas('mahasiswa', ['id' => 1, 'id_dosen_wali' => 10]);
        $this->assertDatabaseHas('mahasiswa', ['id' => 2, 'id_dosen_wali' => 10]);

        $action->execute(new BulkUpsertDosenPerwalianItemData(
            dosenId: 20,
            mahasiswaIds: [1, 2],
        ));

        self::assertSame(2, DB::table('dosen_perwalian')->count());
        self::assertSame(2, DB::table('dosen_perwalian')->where('id_dosen', 20)->count());
        $this->assertDatabaseHas('mahasiswa', ['id' => 1, 'id_dosen_wali' => 20]);
    }

    public function test_assignment_route_uses_the_specific_rbac_permission(): void
    {
        $route = Route::getRoutes()->getByName('akademik.perwalian.assignment.assign');

        self::assertNotNull($route);
        self::assertSame('api/akademik/perwalian/assignment', $route->uri());
        self::assertContains(
            'permission:akademik.perwalian.assignment.assign',
            $route->gatherMiddleware(),
        );
    }
}
