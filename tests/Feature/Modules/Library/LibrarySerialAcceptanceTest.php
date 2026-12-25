<?php

namespace Tests\Feature\Modules\Library;

use App\Modules\Library\Infrastructure\Database\Seeders\LibraryDatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class LibrarySerialAcceptanceTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.defer_until_commit' => false]);
        $this->seed(LibraryDatabaseSeeder::class);
        $this->disablePermissionMiddleware();
        $this->actingAs($this->createUser(), 'api');
    }

    public function test_subscription_generate_receive_missing_and_renew_lifecycle(): void
    {
        $bibliographyId = $this->bibliography();
        $frequencyId = DB::table('digilib_frequencies')->insertGetId([
            'code' => 'WEEKLY-'.Str::upper(Str::random(6)),
            'name' => 'Mingguan',
            'interval_days' => 7,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $created = $this->postJson('/api/library/serial/subscriptions', [
            'bibliography_id' => $bibliographyId,
            'frequency_id' => $frequencyId,
            'subscription_number' => 'SUB-'.Str::upper(Str::random(8)),
            'start_date' => today()->toDateString(),
            'end_date' => today()->addMonths(6)->toDateString(),
            'status' => 'cancelled',
        ])->assertUnprocessable()->assertJsonValidationErrors('status');

        $created = $this->postJson('/api/library/serial/subscriptions', [
            'bibliography_id' => $bibliographyId,
            'frequency_id' => $frequencyId,
            'subscription_number' => 'SUB-'.Str::upper(Str::random(8)),
            'start_date' => today()->toDateString(),
            'end_date' => today()->addMonths(6)->toDateString(),
        ])->assertCreated()->assertJsonPath('data.status', 'active');

        $subscriptionId = (int) $created->json('data.id');
        $generated = $this->postJson("/api/library/serial/subscriptions/{$subscriptionId}/generate-issues", [
            'count' => 2,
            'first_expected_date' => today()->toDateString(),
            'issue_code_prefix' => 'VOL-2026',
            'starting_number' => 1,
            'volume' => '12',
        ])->assertCreated()->assertJsonCount(2, 'data');

        $firstIssueId = (int) $generated->json('data.0.id');
        $secondIssueId = (int) $generated->json('data.1.id');
        $this->postJson("/api/library/serial/issues/{$firstIssueId}/receive", [
            'register_item' => true,
            'barcode' => 'SER-'.Str::upper(Str::random(10)),
            'collection_type_id' => DB::table('digilib_collection_types')->where('code', 'GENERAL')->value('id'),
            'location_id' => $this->location(),
            'item_status_id' => DB::table('digilib_item_statuses')->where('code', 'AVAILABLE')->value('id'),
        ])->assertOk()->assertJsonPath('data.status', 'received');

        self::assertSame(1, DB::table('digilib_items')->where('bibliography_id', $bibliographyId)->count());
        $this->postJson("/api/library/serial/issues/{$secondIssueId}/missing")
            ->assertOk()->assertJsonPath('data.status', 'missing');
        $this->postJson("/api/library/serial/subscriptions/{$subscriptionId}/renew", [
            'end_date' => today()->addYear()->toDateString(),
        ])->assertOk()->assertJsonPath('data.status', 'active');
    }

    private function bibliography(): int
    {
        return (int) DB::table('digilib_bibliographies')->insertGetId([
            'title' => 'Jurnal Sistem Informasi '.Str::random(6),
            'material_type_id' => DB::table('digilib_material_types')->where('code', 'JOURNAL')->value('id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function location(): int
    {
        return (int) DB::table('digilib_locations')->insertGetId([
            'code' => 'SER-LOC-'.Str::upper(Str::random(6)),
            'name' => 'Rak Terbitan Berseri',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
