<?php

namespace Tests\Feature\Akademik\Kurikulum;

use App\Core\Infrastructure\Database\DatabaseTransactionManager;
use App\Modules\Akademik\Application\Actions\Kurikulum\BulkUpsertObeSubCpmkAction;
use App\Modules\Akademik\Application\DTO\Kurikulum\BulkUpsertObeSubCpmkItemData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeSubCpmkMutationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class BulkUpsertObeSubCpmkActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('obe_sub_cpmk', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('id_obe_cpmk_cpl')->nullable();
            $table->string('kode');
            $table->string('deskripsi');
            $table->string('indikator')->nullable();
            $table->unsignedInteger('bobot_cpmk')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        $this->seedRecords();
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');

        parent::tearDown();
    }

    public function test_action_updates_all_sub_cpmk_weights_in_one_transaction(): void
    {
        $records = $this->action()->execute($this->weightItems([
            287 => 50,
            291 => 30,
            292 => 20,
        ]));

        self::assertSame([287, 291, 292], $records->pluck('id')->all());
        self::assertSame([50, 30, 20], $records->pluck('bobot_cpmk')->all());
        $this->assertDatabaseHas('obe_sub_cpmk', ['id' => 287, 'bobot_cpmk' => 50]);
        $this->assertDatabaseHas('obe_sub_cpmk', ['id' => 291, 'bobot_cpmk' => 30]);
        $this->assertDatabaseHas('obe_sub_cpmk', ['id' => 292, 'bobot_cpmk' => 20]);
    }

    public function test_action_rolls_back_all_updates_when_one_id_does_not_exist(): void
    {
        try {
            $this->action()->execute($this->weightItems([
                287 => 60,
                999 => 40,
            ]));

            self::fail('Expected a missing Sub-CPMK ID to abort the bulk update.');
        } catch (ModelNotFoundException) {
            $this->assertDatabaseHas('obe_sub_cpmk', ['id' => 287, 'bobot_cpmk' => 10]);
        }
    }

    private function action(): BulkUpsertObeSubCpmkAction
    {
        return new BulkUpsertObeSubCpmkAction(
            new DatabaseTransactionManager,
            new ObeSubCpmkMutationService,
        );
    }

    /**
     * @param array<int, int> $weightsById
     * @return list<BulkUpsertObeSubCpmkItemData>
     */
    private function weightItems(array $weightsById): array
    {
        $items = [];

        foreach ($weightsById as $id => $weight) {
            $items[] = new BulkUpsertObeSubCpmkItemData(
                id: (string) $id,
                attributes: ['bobot_cpmk' => $weight],
            );
        }

        return $items;
    }

    private function seedRecords(): void
    {
        $now = now();

        DB::table('obe_sub_cpmk')->insert([
            ['id' => 287, 'id_obe_cpmk_cpl' => 1, 'kode' => 'SUB-287', 'deskripsi' => 'Sub CPMK 287', 'indikator' => null, 'bobot_cpmk' => 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
            ['id' => 291, 'id_obe_cpmk_cpl' => 1, 'kode' => 'SUB-291', 'deskripsi' => 'Sub CPMK 291', 'indikator' => null, 'bobot_cpmk' => 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
            ['id' => 292, 'id_obe_cpmk_cpl' => 1, 'kode' => 'SUB-292', 'deskripsi' => 'Sub CPMK 292', 'indikator' => null, 'bobot_cpmk' => 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
        ]);
    }
}
