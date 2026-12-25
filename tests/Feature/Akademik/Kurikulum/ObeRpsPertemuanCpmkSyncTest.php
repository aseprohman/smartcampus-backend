<?php

namespace Tests\Feature\Akademik\Kurikulum;

use App\Core\Infrastructure\Database\DatabaseTransactionManager;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateObeRpsPertemuanAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateObeRpsPertemuanAction;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeRpsPertemuanData;
use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateObeRpsPertemuanData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeRpsPertemuanMutationService;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreObeRpsPertemuanRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateObeRpsPertemuanRequest;
use Illuminate\Container\Container;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Factory;
use Tests\TestCase;

final class ObeRpsPertemuanCpmkSyncTest extends TestCase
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

    public function test_store_payload_maps_subcpmk_selection_outside_main_attributes(): void
    {
        $request = StoreObeRpsPertemuanRequest::create('/', 'POST', [
            'minggu_ke' => 6,
            'materi' => 'sasdad',
            'metode' => 'Project Based',
            'aktivitas' => 'sadasdasdasd',
            'estimasi_waktu' => null,
            'is_assesment' => false,
            'id_obe_metode_assesment' => null,
            'is_group_based' => false,
            'is_rubric_based' => false,
            'cpmk_subcpmk_ids' => [292, 291, 287],
            'cpmk_subcpmk_mode' => 'subcpmk',
        ]);
        $validator = $this->validator()->make($request->all(), $request->rules());
        $request->setValidator($validator);

        self::assertFalse($validator->fails(), $validator->errors()->toJson());

        $data = $request->toData();

        self::assertSame('subcpmk', $data->cpmkSubcpmkMode);
        self::assertSame([292, 291, 287], $data->cpmkSubcpmkIds);
        self::assertArrayNotHasKey('cpmk_subcpmk_ids', $data->attributes);
        self::assertArrayNotHasKey('cpmk_subcpmk_mode', $data->attributes);
    }

    public function test_create_action_syncs_bulk_subcpmk_mappings(): void
    {
        $model = $this->createAction()->execute(
            new CreateObeRpsPertemuanData(
                attributes: [
                    'minggu_ke' => 6,
                    'materi' => 'Project Based Learning',
                ],
                cpmkSubcpmkMode: 'subcpmk',
                cpmkSubcpmkIds: [292, 291, 287],
            ),
            forcedAttributes: ['id_obe_rps' => 6],
        );

        $mappings = DB::table('obe_rps_pertemuan_cpmk')
            ->where('id_obe_rps_pertemuan', $model->getKey())
            ->orderBy('id_obe_sub_cpmk')
            ->get();

        self::assertSame([287, 291, 292], $mappings->pluck('id_obe_sub_cpmk')->map(fn ($id): int => (int) $id)->all());
        self::assertSame([null, null, null], $mappings->pluck('id_obe_cpmk_cpl')->all());
        $this->assertDatabaseHas('obe_rps_pertemuan', [
            'id' => $model->getKey(),
            'id_obe_rps' => 6,
            'minggu_ke' => 6,
            'materi' => 'Project Based Learning',
        ]);
    }

    public function test_update_payload_maps_cpmk_selection_outside_main_attributes(): void
    {
        $request = UpdateObeRpsPertemuanRequest::create('/', 'PUT', [
            'materi' => 'Materi diperbarui',
            'cpmk_subcpmk_ids' => [501, 502],
            'cpmk_subcpmk_mode' => 'cpmk',
        ]);
        $validator = $this->validator()->make($request->all(), $request->rules());
        $request->setValidator($validator);

        self::assertFalse($validator->fails(), $validator->errors()->toJson());

        $data = $request->toData();

        self::assertSame('cpmk', $data->cpmkSubcpmkMode);
        self::assertSame([501, 502], $data->cpmkSubcpmkIds);
        self::assertSame(['materi' => 'Materi diperbarui'], $data->attributes);
    }

    public function test_selection_payload_rejects_ids_from_the_wrong_mode_table(): void
    {
        $request = StoreObeRpsPertemuanRequest::create('/', 'POST', [
            'minggu_ke' => 6,
            'materi' => 'Materi',
            'cpmk_subcpmk_ids' => [501],
            'cpmk_subcpmk_mode' => 'subcpmk',
        ]);
        $validator = $this->validator()->make($request->all(), $request->rules());

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('cpmk_subcpmk_ids.0', $validator->errors()->toArray());
    }

    public function test_update_action_switches_subcpmk_mappings_to_cpmk_mappings(): void
    {
        $model = $this->createAction()->execute(
            new CreateObeRpsPertemuanData(
                attributes: ['minggu_ke' => 6, 'materi' => 'Materi awal'],
                cpmkSubcpmkMode: 'subcpmk',
                cpmkSubcpmkIds: [287, 291],
            ),
            forcedAttributes: ['id_obe_rps' => 6],
        );

        $updated = $this->updateAction()->execute(
            id: (string) $model->getKey(),
            data: new UpdateObeRpsPertemuanData(
                attributes: ['materi' => 'Materi diperbarui'],
                cpmkSubcpmkMode: 'cpmk',
                cpmkSubcpmkIds: [501, 502],
            ),
            constraints: ['id_obe_rps' => 6],
        );

        $mappings = DB::table('obe_rps_pertemuan_cpmk')
            ->where('id_obe_rps_pertemuan', $updated->getKey())
            ->orderBy('id_obe_cpmk_cpl')
            ->get();

        self::assertSame([501, 502], $mappings->pluck('id_obe_cpmk_cpl')->map(fn ($id): int => (int) $id)->all());
        self::assertSame([null, null], $mappings->pluck('id_obe_sub_cpmk')->all());
        self::assertSame('Materi diperbarui', $updated->materi);
    }

    public function test_update_without_selection_payload_keeps_existing_mappings(): void
    {
        $model = $this->createAction()->execute(
            new CreateObeRpsPertemuanData(
                attributes: ['minggu_ke' => 6, 'materi' => 'Materi awal'],
                cpmkSubcpmkMode: 'cpmk',
                cpmkSubcpmkIds: [501, 502],
            ),
            forcedAttributes: ['id_obe_rps' => 6],
        );

        $this->updateAction()->execute(
            id: (string) $model->getKey(),
            data: new UpdateObeRpsPertemuanData(attributes: ['materi' => 'Tanpa sinkronisasi']),
            constraints: ['id_obe_rps' => 6],
        );

        self::assertSame(
            [501, 502],
            DB::table('obe_rps_pertemuan_cpmk')
                ->where('id_obe_rps_pertemuan', $model->getKey())
                ->orderBy('id_obe_cpmk_cpl')
                ->pluck('id_obe_cpmk_cpl')
                ->map(fn ($id): int => (int) $id)
                ->all(),
        );
    }

    private function createAction(): CreateObeRpsPertemuanAction
    {
        return new CreateObeRpsPertemuanAction(
            new DatabaseTransactionManager,
            new ObeRpsPertemuanMutationService,
        );
    }

    private function updateAction(): UpdateObeRpsPertemuanAction
    {
        return new UpdateObeRpsPertemuanAction(
            new DatabaseTransactionManager,
            new ObeRpsPertemuanMutationService,
        );
    }

    private function createTables(): void
    {
        Schema::create('obe_rps_pertemuan', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_obe_rps');
            $table->unsignedSmallInteger('minggu_ke');
            $table->string('materi', 500);
            $table->string('metode', 200)->nullable();
            $table->string('aktivitas', 500)->nullable();
            $table->unsignedInteger('estimasi_waktu')->nullable();
            $table->boolean('is_assesment')->default(false);
            $table->unsignedInteger('id_obe_metode_assesment')->nullable();
            $table->boolean('is_group_based')->nullable();
            $table->boolean('is_rubric_based')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('obe_rps_pertemuan_cpmk', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_obe_rps_pertemuan');
            $table->unsignedInteger('id_obe_cpmk_cpl')->nullable();
            $table->unsignedInteger('id_obe_sub_cpmk')->nullable();
            $table->unique(['id_obe_rps_pertemuan', 'id_obe_cpmk_cpl']);
            $table->unique(['id_obe_rps_pertemuan', 'id_obe_sub_cpmk']);
        });

        Schema::create('obe_cpmk_cpl', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
        });

        Schema::create('obe_sub_cpmk', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->softDeletes();
        });
    }

    private function seedReferences(): void
    {
        DB::table('obe_cpmk_cpl')->insert([
            ['id' => 501],
            ['id' => 502],
        ]);
        DB::table('obe_sub_cpmk')->insert([
            ['id' => 287, 'deleted_at' => null],
            ['id' => 291, 'deleted_at' => null],
            ['id' => 292, 'deleted_at' => null],
        ]);
    }

    private function validator(): Factory
    {
        return Container::getInstance()->make('validator');
    }
}
