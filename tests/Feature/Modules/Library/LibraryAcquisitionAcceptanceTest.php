<?php

namespace Tests\Feature\Modules\Library;

use App\Modules\Library\Infrastructure\Database\Seeders\LibraryDatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class LibraryAcquisitionAcceptanceTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.defer_until_commit' => false]);
        $this->seed(LibraryDatabaseSeeder::class);
    }

    public function test_acquisition_routes_are_protected_by_explicit_permissions(): void
    {
        $expected = [
            'library.acquisition.orders.index' => 'library.acquisition.orders.index',
            'library.acquisition.orders.show' => 'library.acquisition.orders.show',
            'library.acquisition.orders.store' => 'library.acquisition.orders.store',
            'library.acquisition.orders.update' => 'library.acquisition.orders.update',
            'library.acquisition.orders.destroy' => 'library.acquisition.orders.destroy',
            'library.acquisition.orders.submit' => 'library.acquisition.orders.submit',
            'library.acquisition.orders.receive' => 'library.acquisition.orders.receive',
            'library.acquisition.orders.complete' => 'library.acquisition.orders.complete',
            'library.acquisition.orders.cancel' => 'library.acquisition.orders.cancel',
        ];

        foreach ($expected as $routeName => $permission) {
            $route = Route::getRoutes()->getByName($routeName);
            self::assertNotNull($route, $routeName);
            self::assertContains('auth:api', $route->gatherMiddleware());
            self::assertContains('permission:'.$permission, $route->gatherMiddleware());
        }
    }

    public function test_draft_submit_receive_and_complete_lifecycle_creates_physical_items(): void
    {
        $this->disablePermissionMiddleware();
        $actor = $this->createUser();
        $bibliographyId = $this->bibliography();
        $locationId = $this->location();

        $created = $this->actingAs($actor, 'api')->postJson('/api/library/acquisition/orders', [
            'order_number' => 'PO-'.Str::upper(Str::random(10)),
            'order_date' => today()->toDateString(),
            'expected_date' => today()->addWeek()->toDateString(),
            'currency_code' => 'idr',
            'items' => [[
                'bibliography_id' => $bibliographyId,
                'title_snapshot' => 'Pemrograman Web Modern',
                'quantity' => 2,
                'unit_price' => 125000,
            ]],
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.currency_code', 'IDR')
            ->assertJsonPath('data.total_amount', '250000.00');

        $orderId = (int) $created->json('data.id');
        $lineId = (int) $created->json('data.items.0.id');

        $this->postJson("/api/library/acquisition/orders/{$orderId}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', 'ordered');

        $receivePayload = [
            'lines' => [[
                'order_item_id' => $lineId,
                'quantity' => 2,
                'barcodes' => ['ACQ-'.Str::upper(Str::random(10)), 'ACQ-'.Str::upper(Str::random(10))],
            ]],
            'collection_type_id' => DB::table('digilib_collection_types')->where('code', 'GENERAL')->value('id'),
            'location_id' => $locationId,
            'item_status_id' => DB::table('digilib_item_statuses')->where('code', 'AVAILABLE')->value('id'),
        ];

        $this->postJson("/api/library/acquisition/orders/{$orderId}/receive", $receivePayload)
            ->assertOk()
            ->assertJsonPath('data.status', 'partial')
            ->assertJsonPath('data.items.0.received_quantity', 2)
            ->assertJsonPath('data.items.0.remaining_quantity', 0);

        self::assertSame(2, DB::table('digilib_items')->where('bibliography_id', $bibliographyId)->count());

        $this->postJson("/api/library/acquisition/orders/{$orderId}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', 'received');
        self::assertNotNull(DB::table('digilib_acquisition_orders')->where('id', $orderId)->value('received_date'));
    }

    public function test_server_owns_status_totals_and_rejects_invalid_receive_quantity(): void
    {
        $this->disablePermissionMiddleware();
        $actor = $this->createUser();
        $bibliographyId = $this->bibliography();

        $this->actingAs($actor, 'api')->postJson('/api/library/acquisition/orders', [
            'order_number' => 'PO-'.Str::upper(Str::random(10)),
            'order_date' => today()->toDateString(),
            'status' => 'received',
            'total_amount' => 1,
            'items' => [[
                'bibliography_id' => $bibliographyId,
                'title_snapshot' => 'Kontrak Data Pengadaan',
                'quantity' => 1,
                'unit_price' => 50000,
            ]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['status', 'total_amount']);

        $created = $this->postJson('/api/library/acquisition/orders', [
            'order_number' => 'PO-'.Str::upper(Str::random(10)),
            'order_date' => today()->toDateString(),
            'items' => [[
                'bibliography_id' => $bibliographyId,
                'title_snapshot' => 'Kontrak Data Pengadaan',
                'quantity' => 1,
                'unit_price' => 50000,
            ]],
        ])->assertCreated();

        $orderId = (int) $created->json('data.id');
        $lineId = (int) $created->json('data.items.0.id');
        $this->postJson("/api/library/acquisition/orders/{$orderId}/submit")->assertOk();
        $this->postJson("/api/library/acquisition/orders/{$orderId}/receive", [
            'lines' => [['order_item_id' => $lineId, 'quantity' => 2, 'barcodes' => ['A-1', 'A-2']]],
            'collection_type_id' => DB::table('digilib_collection_types')->where('code', 'GENERAL')->value('id'),
            'location_id' => $this->location(),
            'item_status_id' => DB::table('digilib_item_statuses')->where('code', 'AVAILABLE')->value('id'),
        ])->assertUnprocessable()->assertJsonValidationErrors('lines.0.quantity');
    }

    private function bibliography(): int
    {
        return (int) DB::table('digilib_bibliographies')->insertGetId([
            'title' => 'Acquisition '.Str::random(8),
            'material_type_id' => DB::table('digilib_material_types')->where('code', 'BOOK')->value('id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function location(): int
    {
        return (int) DB::table('digilib_locations')->insertGetId([
            'code' => 'LOC-'.Str::upper(Str::random(8)),
            'name' => 'Ruang Koleksi Utama',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
