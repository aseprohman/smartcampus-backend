<?php

namespace Tests\Feature\Modules\Library;

use App\Modules\Library\Application\Services\Configuration\LibraryConfigurationService;
use App\Modules\Library\Infrastructure\Database\Seeders\LibraryDatabaseSeeder;
use Illuminate\Support\Facades\Route;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class LibraryConfigurationAcceptanceTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LibraryDatabaseSeeder::class);
        $this->disablePermissionMiddleware();
        $this->actingAs($this->createUser(), 'api');
    }

    public function test_non_secret_configuration_is_persisted_and_used_by_service(): void
    {
        self::assertContains('permission:library.configuration.view', Route::getRoutes()->getByName('library.configuration.show')->gatherMiddleware());
        self::assertContains('permission:library.configuration.manage', Route::getRoutes()->getByName('library.configuration.update')->gatherMiddleware());

        $this->getJson('/api/library/configuration')->assertOk()->assertJsonPath('data.reservation_expiration_hours', 48);
        $this->putJson('/api/library/configuration', [
            'reservation_expiration_hours' => 72,
            'repository_max_upload_mb' => 250,
            'public_catalog_page_size' => 30,
            'barcode_prefix' => 'DIGI-',
            'secret' => 'must-not-persist',
        ])->assertUnprocessable()->assertJsonValidationErrors('secret');

        $this->putJson('/api/library/configuration', [
            'reservation_expiration_hours' => 72,
            'repository_max_upload_mb' => 250,
            'public_catalog_page_size' => 30,
            'barcode_prefix' => 'DIGI-',
        ])->assertOk()->assertJsonPath('data.reservation_expiration_hours', 72);

        self::assertSame(250, app(LibraryConfigurationService::class)->integer('repository_max_upload_mb', 100));
        self::assertSame(30, app(LibraryConfigurationService::class)->integer('public_catalog_page_size', 20));
    }
}
