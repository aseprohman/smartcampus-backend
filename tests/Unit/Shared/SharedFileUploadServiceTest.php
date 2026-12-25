<?php

namespace Tests\Unit\Shared;

use App\Core\Application\Exceptions\NotFoundException;
use App\Core\Application\Exceptions\ValidationException;
use App\Modules\Shared\Application\Services\SharedFileUploadService;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\FileCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\SharedDocumentsDatabase;
use Tests\TestCase;

final class SharedFileUploadServiceTest extends TestCase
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

    public function test_it_inserts_uploaded_file_and_returns_new_id(): void
    {
        $category = $this->category('documents/pmb');
        $uploadedFile = UploadedFile::fake()->create('ijazah.pdf', 128, 'application/pdf');

        $fileId = app(SharedFileUploadService::class)->storeOrUpdate($uploadedFile, $category->id, 'insert');

        $file = File::query()->findOrFail($fileId);

        self::assertSame($category->id, $file->id_file_category);
        self::assertTrue((bool) $file->need_parse);
        self::assertNull($file->completed_parse);
        self::assertNotSame('', (string) $file->doc_id);
        self::assertSame('application/pdf', $file->file_type);
        Storage::disk('local')->assertExists('documents/pmb/'.$file->file_src);
    }

    public function test_it_updates_existing_row_and_preserves_doc_id_and_completed_parse(): void
    {
        $oldCategory = $this->category('documents/old', false);
        $newCategory = $this->category('documents/new', true);
        $existing = File::query()->create([
            'file_src' => 'old.pdf',
            'file_size' => '100',
            'file_type' => 'application/pdf',
            'description' => 'old',
            'id_file_category' => $oldCategory->id,
            'doc_id' => '8c1a96df-843d-46ca-98fc-17e342f5f299',
            'completed_parse' => true,
            'need_parse' => false,
        ]);

        Storage::disk('local')->put('documents/old/old.pdf', 'old-content');

        $fileId = app(SharedFileUploadService::class)->storeOrUpdate(
            UploadedFile::fake()->create('new.pdf', 256, 'application/pdf'),
            $newCategory->id,
            'update',
            $existing->id,
        );

        $fresh = $existing->fresh();

        self::assertSame($existing->id, $fileId);
        self::assertSame($newCategory->id, $fresh->id_file_category);
        self::assertSame('8c1a96df-843d-46ca-98fc-17e342f5f299', $fresh->doc_id);
        self::assertTrue((bool) $fresh->completed_parse);
        self::assertTrue((bool) $fresh->need_parse);
        Storage::disk('local')->assertExists('documents/new/'.$fresh->file_src);
        Storage::disk('local')->assertExists('documents/old/old.pdf');
    }

    public function test_it_fails_when_category_does_not_exist(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('File category 999 was not found.');

        app(SharedFileUploadService::class)->storeOrUpdate(
            UploadedFile::fake()->create('missing.pdf', 64, 'application/pdf'),
            999,
            'insert',
        );
    }

    public function test_it_fails_when_category_path_is_empty(): void
    {
        $category = $this->category('');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('File category path is empty.');

        app(SharedFileUploadService::class)->storeOrUpdate(
            UploadedFile::fake()->create('invalid.pdf', 64, 'application/pdf'),
            $category->id,
            'insert',
        );
    }

    public function test_it_fails_when_mode_is_invalid(): void
    {
        $category = $this->category('documents/test');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Upload mode must be either insert or update.');

        app(SharedFileUploadService::class)->storeOrUpdate(
            UploadedFile::fake()->create('invalid.pdf', 64, 'application/pdf'),
            $category->id,
            'replace',
        );
    }

    public function test_it_fails_when_update_mode_has_no_existing_file_id(): void
    {
        $category = $this->category('documents/test');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('existingFileId is required for update mode.');

        app(SharedFileUploadService::class)->storeOrUpdate(
            UploadedFile::fake()->create('invalid.pdf', 64, 'application/pdf'),
            $category->id,
            'update',
        );
    }

    public function test_it_fails_when_existing_file_for_update_is_missing(): void
    {
        $category = $this->category('documents/test');

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('File 999 was not found.');

        app(SharedFileUploadService::class)->storeOrUpdate(
            UploadedFile::fake()->create('invalid.pdf', 64, 'application/pdf'),
            $category->id,
            'update',
            999,
        );
    }

    private function category(string $path, bool $needParse = true): FileCategory
    {
        return FileCategory::query()->create([
            'category' => 'Test',
            'path' => $path,
            'need_parse' => $needParse,
        ]);
    }
}
