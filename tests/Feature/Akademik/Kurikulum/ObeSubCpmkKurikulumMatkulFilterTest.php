<?php

namespace Tests\Feature\Akademik\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\IndexObeSubCpmkData;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeSubCpmkListQuery;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentObeSubCpmkRepository;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeSubCpmk;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class ObeSubCpmkKurikulumMatkulFilterTest extends TestCase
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

    public function test_index_query_filters_sub_cpmk_by_kurikulum_matkul_through_cpmk_mapping(): void
    {
        $query = new GetObeSubCpmkListQuery(new EloquentObeSubCpmkRepository);

        $paginator = $query->execute(new IndexObeSubCpmkData(
            filters: ['id_kurikulum_matkul' => 5464],
            perPage: 20,
        ));

        self::assertSame([1002, 1001], $this->idsFromPaginator($paginator->items()));
    }

    public function test_kurikulum_matkul_filter_keeps_direct_sub_cpmk_filters_active(): void
    {
        $query = new GetObeSubCpmkListQuery(new EloquentObeSubCpmkRepository);

        $paginator = $query->execute(new IndexObeSubCpmkData(
            filters: [
                'id_kurikulum_matkul' => 5464,
                'is_active' => true,
            ],
            perPage: 20,
        ));

        self::assertSame([1001], $this->idsFromPaginator($paginator->items()));
    }

    private function createTables(): void
    {
        Schema::create('obe_cpmk', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('id_kurikulum_matkul');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('obe_cpl', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('obe_cpmk_cpl', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('id_obe_cpmk');
            $table->unsignedInteger('id_obe_cpl');
            $table->timestamps();
        });

        Schema::create('obe_sub_cpmk', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('id_obe_cpmk_cpl');
            $table->string('kode');
            $table->text('deskripsi');
            $table->text('indikator')->nullable();
            $table->unsignedInteger('bobot_cpmk');
            $table->boolean('is_active');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    private function seedRecords(): void
    {
        $now = now();

        DB::table('obe_cpmk')->insert([
            ['id' => 101, 'id_kurikulum_matkul' => 5464, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
            ['id' => 102, 'id_kurikulum_matkul' => 9999, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
        ]);

        DB::table('obe_cpl')->insert([
            ['id' => 201, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
            ['id' => 202, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
        ]);

        DB::table('obe_cpmk_cpl')->insert([
            ['id' => 501, 'id_obe_cpmk' => 101, 'id_obe_cpl' => 201, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 502, 'id_obe_cpmk' => 102, 'id_obe_cpl' => 202, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('obe_sub_cpmk')->insert([
            ['id' => 1001, 'id_obe_cpmk_cpl' => 501, 'kode' => 'SUB-1', 'deskripsi' => 'Aktif', 'indikator' => null, 'bobot_cpmk' => 50, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
            ['id' => 1002, 'id_obe_cpmk_cpl' => 501, 'kode' => 'SUB-2', 'deskripsi' => 'Nonaktif', 'indikator' => null, 'bobot_cpmk' => 50, 'is_active' => false, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
            ['id' => 1003, 'id_obe_cpmk_cpl' => 502, 'kode' => 'SUB-3', 'deskripsi' => 'Kurikulum lain', 'indikator' => null, 'bobot_cpmk' => 100, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
        ]);
    }

    /**
     * @param array<int, ObeSubCpmk> $items
     * @return list<int>
     */
    private function idsFromPaginator(array $items): array
    {
        return array_map(
            static fn (ObeSubCpmk $model): int => (int) $model->getKey(),
            $items,
        );
    }
}
