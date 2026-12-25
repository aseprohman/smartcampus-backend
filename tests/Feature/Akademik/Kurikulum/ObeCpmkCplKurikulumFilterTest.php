<?php

namespace Tests\Feature\Akademik\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\IndexObeCpmkCplData;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeCpmkCplListQuery;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentObeCpmkCplRepository;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpmkCpl;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexObeCpmkCplRequest;
use Illuminate\Container\Container;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Factory;
use Tests\TestCase;

final class ObeCpmkCplKurikulumFilterTest extends TestCase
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

    public function test_index_query_filters_cpmk_cpl_through_kurikulum_matkul_and_cpmk(): void
    {
        $query = new GetObeCpmkCplListQuery(new EloquentObeCpmkCplRepository);

        $paginator = $query->execute(new IndexObeCpmkCplData(
            filters: ['id_kurikulum' => 10],
            perPage: 20,
        ));

        self::assertSame([1001], $this->idsFromPaginator($paginator->items()));
    }

    public function test_index_request_and_query_support_direct_kurikulum_matkul_filter(): void
    {
        $request = IndexObeCpmkCplRequest::create('/', 'GET', [
            'id_kurikulum_matkul' => 5468,
            'page' => 1,
            'per_page' => 10,
            'sort_by' => 'id',
            'sort_order' => 'desc',
        ]);
        $validator = $this->validator()->make($request->all(), $request->rules());
        $request->setValidator($validator);

        self::assertFalse($validator->fails());
        self::assertSame(['id_kurikulum_matkul' => 5468], $request->toData()->filters);

        $query = new GetObeCpmkCplListQuery(new EloquentObeCpmkCplRepository);
        $paginator = $query->execute($request->toData());

        self::assertSame([1001], $this->idsFromPaginator($paginator->items()));
    }

    public function test_index_request_rejects_non_integer_kurikulum_matkul_filter(): void
    {
        $request = IndexObeCpmkCplRequest::create('/', 'GET', [
            'id_kurikulum_matkul' => 'invalid',
        ]);
        $validator = $this->validator()->make($request->all(), $request->rules());

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('id_kurikulum_matkul', $validator->errors()->toArray());
    }

    public function test_kurikulum_filter_keeps_direct_cpmk_cpl_filters_active(): void
    {
        $query = new GetObeCpmkCplListQuery(new EloquentObeCpmkCplRepository);

        $paginator = $query->execute(new IndexObeCpmkCplData(
            filters: [
                'id_kurikulum' => 20,
                'id_obe_cpl' => 202,
            ],
            perPage: 20,
        ));

        self::assertSame([1003], $this->idsFromPaginator($paginator->items()));
    }

    private function createTables(): void
    {
        Schema::create('m_kurikulum_matkul', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('id_kurikulum');
            $table->timestamps();
            $table->softDeletes();
        });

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
            $table->decimal('bobot_kontribusi', 15, 2);
            $table->timestamps();
        });
    }

    private function seedRecords(): void
    {
        $now = now();

        DB::table('m_kurikulum_matkul')->insert([
            ['id' => 5468, 'id_kurikulum' => 10, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
            ['id' => 12, 'id_kurikulum' => 20, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
            ['id' => 13, 'id_kurikulum' => 10, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => $now],
        ]);

        DB::table('obe_cpmk')->insert([
            ['id' => 101, 'id_kurikulum_matkul' => 5468, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
            ['id' => 102, 'id_kurikulum_matkul' => 12, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
            ['id' => 103, 'id_kurikulum_matkul' => 12, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
            ['id' => 104, 'id_kurikulum_matkul' => 13, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
        ]);

        DB::table('obe_cpl')->insert([
            ['id' => 201, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
            ['id' => 202, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
        ]);

        DB::table('obe_cpmk_cpl')->insert([
            ['id' => 1001, 'id_obe_cpmk' => 101, 'id_obe_cpl' => 201, 'bobot_kontribusi' => 50, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 1002, 'id_obe_cpmk' => 102, 'id_obe_cpl' => 201, 'bobot_kontribusi' => 40, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 1003, 'id_obe_cpmk' => 103, 'id_obe_cpl' => 202, 'bobot_kontribusi' => 60, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 1004, 'id_obe_cpmk' => 104, 'id_obe_cpl' => 201, 'bobot_kontribusi' => 30, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    /**
     * @param array<int, ObeCpmkCpl> $items
     * @return list<int>
     */
    private function idsFromPaginator(array $items): array
    {
        return array_map(
            static fn (ObeCpmkCpl $model): int => (int) $model->getKey(),
            $items,
        );
    }

    private function validator(): Factory
    {
        return Container::getInstance()->make('validator');
    }
}
