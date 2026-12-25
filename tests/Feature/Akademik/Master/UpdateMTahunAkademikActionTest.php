<?php

namespace Tests\Feature\Akademik\Master;

use App\Core\Infrastructure\Database\DatabaseTransactionManager;
use App\Modules\Akademik\Application\Actions\Master\UpdateMTahunAkademikAction;
use App\Modules\Akademik\Application\DTO\Master\UpdateMTahunAkademikData;
use App\Modules\Akademik\Application\Services\Master\MTahunAkademikMutationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class UpdateMTahunAkademikActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('m_tahun_akademik', function (Blueprint $table): void {
            $table->increments('id');
            $table->smallInteger('tahun_1');
            $table->smallInteger('tahun_2');
            $table->string('jenis');
            $table->boolean('is_active')->nullable()->default(false);
            $table->string('id_feeder', 50)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $this->seedAcademicYears();
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');

        parent::tearDown();
    }

    public function test_activating_an_academic_year_deactivates_the_other_active_record(): void
    {
        $updated = $this->action()->execute(
            '2',
            new UpdateMTahunAkademikData(['is_active' => true]),
        );

        self::assertTrue($updated->is_active);
        $this->assertDatabaseHas('m_tahun_akademik', ['id' => 1, 'is_active' => false]);
        $this->assertDatabaseHas('m_tahun_akademik', ['id' => 2, 'is_active' => true]);
        self::assertSame(1, DB::table('m_tahun_akademik')->where('is_active', true)->count());
    }

    public function test_updating_without_is_active_does_not_change_the_active_record(): void
    {
        $this->action()->execute(
            '2',
            new UpdateMTahunAkademikData(['jenis' => 'Pendek']),
        );

        $this->assertDatabaseHas('m_tahun_akademik', ['id' => 1, 'is_active' => true]);
        $this->assertDatabaseHas('m_tahun_akademik', ['id' => 2, 'is_active' => false, 'jenis' => 'Pendek']);
        self::assertSame(1, DB::table('m_tahun_akademik')->where('is_active', true)->count());
    }

    private function action(): UpdateMTahunAkademikAction
    {
        return new UpdateMTahunAkademikAction(
            new DatabaseTransactionManager,
            new MTahunAkademikMutationService,
        );
    }

    private function seedAcademicYears(): void
    {
        $now = now();

        DB::table('m_tahun_akademik')->insert([
            [
                'id' => 1,
                'tahun_1' => 2025,
                'tahun_2' => 2026,
                'jenis' => 'Ganjil',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 2,
                'tahun_1' => 2025,
                'tahun_2' => 2026,
                'jenis' => 'Genap',
                'is_active' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
