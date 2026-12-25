<?php

namespace Tests\Feature\Console;

use App\Modules\Shared\Application\Services\SharedFileUploadService;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\FileCategory;
use Illuminate\Support\Facades\Storage;
use Tests\Support\SharedDocumentsDatabase;
use Tests\TestCase;

final class EnsureFileCategoryStorageFolderCommandTest extends TestCase
{
    use SharedDocumentsDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSharedDocumentsDatabase();
        config()->set('filesystems.default', 'local');
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        $this->tearDownSharedDocumentsDatabase();

        parent::tearDown();
    }

    public function test_it_creates_missing_storage_folder_for_category_path(): void
    {
        $category = FileCategory::query()->create([
            'category' => 'Logo',
            'path' => 'logo',
            'need_parse' => false,
        ]);

        self::assertFalse(Storage::disk('local')->directoryExists('logo'));

        $this->artisan('shared:documents:ensure-storage-folder', [
            'id_file_category' => $category->id,
        ])->assertSuccessful();

        self::assertTrue(Storage::disk('local')->directoryExists('logo'));
    }
}
