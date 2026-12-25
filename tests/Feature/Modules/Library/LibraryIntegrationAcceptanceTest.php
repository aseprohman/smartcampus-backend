<?php

namespace Tests\Feature\Modules\Library;

use App\Modules\Library\Infrastructure\Database\Seeders\LibraryDatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class LibraryIntegrationAcceptanceTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LibraryDatabaseSeeder::class);
        $this->disablePermissionMiddleware();
        $this->actingAs($this->createUser(), 'api');
    }

    public function test_source_management_and_record_history_are_available_but_execution_is_not_simulated(): void
    {
        self::assertContains('permission:library.integration.view', Route::getRoutes()->getByName('library.integrations.index')->gatherMiddleware());
        self::assertContains('permission:library.integration.records.view', Route::getRoutes()->getByName('library.integration-records.index')->gatherMiddleware());
        self::assertNull(Route::getRoutes()->getByName('library.integrations.execute'));

        $this->postJson('/api/library/integrations', [
            'code' => 'SENSITIVE-'.Str::upper(Str::random(4)),
            'name' => 'Provider dengan credential mentah',
            'integration_type' => 'sru',
            'base_url' => 'https://catalog.example.test/sru',
            'config' => ['api_key' => 'must-not-persist'],
        ])->assertUnprocessable()->assertJsonValidationErrors('config.api_key');

        $created = $this->postJson('/api/library/integrations', [
            'code' => 'SRU-'.Str::upper(Str::random(6)),
            'name' => 'Katalog Nasional SRU',
            'integration_type' => 'sru',
            'base_url' => 'https://catalog.example.test/sru',
            'config' => ['record_schema' => 'marcxml', 'timeout_seconds' => 30],
            'is_active' => true,
        ])->assertCreated()
            ->assertJsonPath('data.adapter_available', false)
            ->assertJsonPath('data.execution_status', 'unavailable');

        $sourceId = (int) $created->json('data.id');
        DB::table('digilib_integration_records')->insert([
            'integration_source_id' => $sourceId,
            'direction' => 'inbound',
            'external_record_id' => 'EXT-1001',
            'status' => 'received',
            'correlation_id' => (string) Str::uuid(),
            'created_at' => now(),
        ]);

        $this->getJson('/api/library/integration-records?integration_source_id='.$sourceId)
            ->assertOk()->assertJsonPath('data.0.external_record_id', 'EXT-1001')->assertJsonMissingPath('data.0.raw_record');
    }
}
