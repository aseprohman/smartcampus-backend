<?php

namespace Tests\Feature\Modules\Library;

use App\Modules\Library\Infrastructure\Database\Seeders\LibraryDatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class LibraryRepositoryAcceptanceTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.defer_until_commit' => false, 'library.repository_disk' => 'library-test']);
        Storage::fake('library-test');
        $this->seed(LibraryDatabaseSeeder::class);
        $this->disablePermissionMiddleware();
        $this->actingAs($this->createUser(), 'api');
    }

    public function test_repository_routes_have_explicit_permissions(): void
    {
        foreach ([
            'library.repository.assets.index' => 'library.repository.view',
            'library.repository.assets.store' => 'library.repository.upload',
            'library.repository.assets.update' => 'library.repository.manage',
            'library.repository.assets.destroy' => 'library.repository.manage',
            'library.repository.assets.content' => 'library.repository.download',
        ] as $routeName => $permission) {
            $route = Route::getRoutes()->getByName($routeName);
            self::assertNotNull($route, $routeName);
            self::assertContains('permission:'.$permission, $route->gatherMiddleware());
        }
    }

    public function test_upload_persists_file_metadata_and_bibliography_attachment(): void
    {
        $bibliographyId = (int) DB::table('digilib_bibliographies')->insertGetId([
            'title' => 'Repository '.Str::random(8),
            'material_type_id' => DB::table('digilib_material_types')->where('code', 'THESIS')->value('id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $created = $this->post('/api/library/repository/assets', [
            'file' => UploadedFile::fake()->create('skripsi-informatika.pdf', 512, 'application/pdf'),
            'asset_type' => 'document',
            'title' => 'Naskah Lengkap Skripsi Informatika',
            'visibility' => 'authenticated',
            'bibliography_id' => $bibliographyId,
            'relation_code' => 'fulltext',
            'is_primary' => true,
            'object_key' => 'forbidden.pdf',
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('object_key');

        $created = $this->post('/api/library/repository/assets', [
            'file' => UploadedFile::fake()->create('skripsi-informatika.pdf', 512, 'application/pdf'),
            'asset_type' => 'document',
            'title' => 'Naskah Lengkap Skripsi Informatika',
            'visibility' => 'authenticated',
            'bibliography_id' => $bibliographyId,
            'relation_code' => 'fulltext',
            'is_primary' => true,
        ], ['Accept' => 'application/json'])->assertCreated()
            ->assertJsonPath('data.processing_status', 'ready')
            ->assertJsonPath('data.visibility', 'authenticated')
            ->assertJsonPath('data.preview_available', true)
            ->assertJsonMissingPath('data.object_key');

        $assetId = (int) $created->json('data.id');
        $objectKey = DB::table('digilib_digital_assets')->where('id', $assetId)->value('object_key');
        Storage::disk('library-test')->assertExists($objectKey);
        self::assertSame(1, DB::table('digilib_bibliography_assets')->where('digital_asset_id', $assetId)->where('bibliography_id', $bibliographyId)->where('is_primary', true)->count());

        $this->putJson("/api/library/repository/assets/{$assetId}", ['processing_status' => 'failed'])
            ->assertUnprocessable()->assertJsonValidationErrors('processing_status');
        $this->get("/api/library/repository/assets/{$assetId}/content", ['Accept' => 'application/pdf'])->assertOk();
    }
}
