<?php

namespace Tests\Feature\Modules\Library;

use App\Modules\Library\Infrastructure\Database\Seeders\LibraryDatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class LibraryStockTakeAcceptanceTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.defer_until_commit' => false]);
        $this->seed(LibraryDatabaseSeeder::class);
        $this->disablePermissionMiddleware();
        $this->actingAs($this->createUser(), 'api');
    }

    public function test_routes_have_explicit_stock_take_permissions(): void
    {
        foreach ([
            'index' => 'view', 'show' => 'view', 'store' => 'create', 'update' => 'update',
            'destroy' => 'delete', 'start' => 'start', 'scan' => 'scan',
            'reconcile' => 'reconcile', 'complete' => 'complete', 'cancel' => 'cancel',
        ] as $routeAction => $permission) {
            $route = Route::getRoutes()->getByName("library.stock-takes.{$routeAction}");
            self::assertNotNull($route, $routeAction);
            self::assertContains('auth:api', $route->gatherMiddleware());
            self::assertContains("permission:library.stocktake.{$permission}", $route->gatherMiddleware());
        }
    }

    public function test_baseline_scan_reconcile_and_complete_lifecycle(): void
    {
        $locationId = $this->location();
        $bibliographyId = $this->bibliography();
        $availableStatusId = (int) DB::table('digilib_item_statuses')->where('code', 'AVAILABLE')->value('id');
        $firstBarcode = 'STK-'.Str::upper(Str::random(10));

        foreach ([$firstBarcode, 'STK-'.Str::upper(Str::random(10))] as $barcode) {
            DB::table('digilib_items')->insert([
                'bibliography_id' => $bibliographyId,
                'barcode' => $barcode,
                'collection_type_id' => DB::table('digilib_collection_types')->where('code', 'GENERAL')->value('id'),
                'location_id' => $locationId,
                'item_status_id' => $availableStatusId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $created = $this->postJson('/api/library/stock-takes', [
            'code' => 'ST-'.Str::upper(Str::random(8)),
            'name' => 'Stock Opname Koleksi Utama',
            'location_id' => $locationId,
            'status' => 'completed',
        ])->assertUnprocessable()->assertJsonValidationErrors('status');

        $created = $this->postJson('/api/library/stock-takes', [
            'code' => 'ST-'.Str::upper(Str::random(8)),
            'name' => 'Stock Opname Koleksi Utama',
            'location_id' => $locationId,
        ])->assertCreated()->assertJsonPath('data.status', 'draft');

        $stockTakeId = (int) $created->json('data.id');
        $this->postJson("/api/library/stock-takes/{$stockTakeId}/start")
            ->assertOk()
            ->assertJsonPath('data.status', 'running')
            ->assertJsonPath('data.expected_count', 2)
            ->assertJsonPath('data.scanned_count', 0);

        $this->postJson("/api/library/stock-takes/{$stockTakeId}/scan", ['barcode' => 'UNKNOWN-BARCODE'])
            ->assertUnprocessable()->assertJsonValidationErrors('barcode');

        $this->postJson("/api/library/stock-takes/{$stockTakeId}/scan", ['barcode' => $firstBarcode])
            ->assertOk()
            ->assertJsonPath('data.found_count', 1)
            ->assertJsonPath('data.scanned_count', 1)
            ->assertJsonPath('data.progress_percent', 50);

        $this->postJson("/api/library/stock-takes/{$stockTakeId}/scan", ['barcode' => $firstBarcode])
            ->assertOk()
            ->assertJsonPath('data.scanned_count', 1);

        $this->postJson("/api/library/stock-takes/{$stockTakeId}/reconcile")
            ->assertOk()
            ->assertJsonPath('data.status', 'reconciling')
            ->assertJsonPath('data.missing_count', 1);

        $this->postJson("/api/library/stock-takes/{$stockTakeId}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        self::assertNotNull(DB::table('digilib_stock_takes')->where('id', $stockTakeId)->value('completed_at'));
        self::assertSame(1, DB::table('digilib_stock_take_items')->where('stock_take_id', $stockTakeId)->where('actual_status', 'missing')->count());
    }

    private function bibliography(): int
    {
        return (int) DB::table('digilib_bibliographies')->insertGetId([
            'title' => 'Stock Take '.Str::random(8),
            'material_type_id' => DB::table('digilib_material_types')->where('code', 'BOOK')->value('id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function location(): int
    {
        return (int) DB::table('digilib_locations')->insertGetId([
            'code' => 'STK-LOC-'.Str::upper(Str::random(6)),
            'name' => 'Ruang Koleksi Stock Opname',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
