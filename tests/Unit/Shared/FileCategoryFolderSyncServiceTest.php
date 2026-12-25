<?php

namespace Tests\Unit\Shared;

use App\Modules\Shared\Application\Services\FileCategoryFolderSyncService;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\FileCategory;
use Tests\Support\SharedDocumentsDatabase;
use Tests\TestCase;

final class FileCategoryFolderSyncServiceTest extends TestCase
{
    use SharedDocumentsDatabase;

    private string $folderPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSharedDocumentsDatabase();
        $this->folderPath = $this->makeTempFolder();
    }

    protected function tearDown(): void
    {
        $this->removeFolder($this->folderPath);
        $this->tearDownSharedDocumentsDatabase();

        parent::tearDown();
    }

    public function test_it_recursively_upserts_files_with_relative_file_src(): void
    {
        $category = $this->category($this->folderPath);
        $this->writeFile('hukum-unej.pdf', 'document one');
        $this->writeFile('sub/fakultas.pdf', 'document two');

        $summary = (new FileCategoryFolderSyncService())->sync($category->id);

        self::assertSame(2, $summary['scanned']);
        self::assertSame(2, $summary['inserted']);
        self::assertSame(0, $summary['updated']);
        self::assertSame(0, $summary['failed']);

        self::assertSame([
            'hukum-unej.pdf',
            'sub/fakultas.pdf',
        ], File::query()->orderBy('file_src')->pluck('file_src')->all());
    }

    public function test_it_adds_laravel_container_prefix_for_storage_category_paths(): void
    {
        $storageRoot = '/var/www/html/storage/app/documents/test-folder-sync';
        $this->removeFolder($storageRoot);
        mkdir($storageRoot, 0777, true);
        file_put_contents($storageRoot.'/hukum-unej.pdf', 'document one');

        try {
            $category = $this->category('/storage/app/documents/test-folder-sync');

            $summary = (new FileCategoryFolderSyncService())->sync($category->id);

            self::assertSame('/storage/app/documents/test-folder-sync', $summary['category_path']);
            self::assertSame($storageRoot, $summary['folder_path']);
            self::assertSame(1, $summary['inserted']);
            self::assertSame('hukum-unej.pdf', File::query()->value('file_src'));
        } finally {
            $this->removeFolder($storageRoot);
        }
    }

    public function test_it_inserts_new_files_with_null_completed_parse_and_doc_id(): void
    {
        $category = $this->category($this->folderPath);
        $this->writeFile('hukum-unej.pdf', 'document one');

        (new FileCategoryFolderSyncService())->sync($category->id);

        $file = File::query()->firstOrFail();

        self::assertSame($category->id, $file->id_file_category);
        self::assertSame('hukum-unej.pdf', $file->file_src);
        self::assertNull($file->completed_parse);
        self::assertTrue($file->need_parse);
        self::assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', (string) $file->doc_id);
        self::assertNotNull($file->file_size);
        self::assertNotNull($file->file_type);
    }

    public function test_it_preserves_existing_completed_parse_and_doc_id(): void
    {
        $category = $this->category($this->folderPath);
        $this->writeFile('queued.pdf', 'queued document');
        $this->writeFile('done.pdf', 'done document');

        $queued = File::query()->create([
            'file_src' => 'queued.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => false,
        ]);

        $done = File::query()->create([
            'file_src' => 'done.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '332407a7-9194-4116-9502-b07f387645e9',
            'completed_parse' => true,
        ]);

        $summary = (new FileCategoryFolderSyncService())->sync($category->id);

        self::assertSame(0, $summary['inserted']);
        self::assertSame(2, $summary['updated']);
        self::assertSame(false, $queued->fresh()->completed_parse);
        self::assertTrue($queued->fresh()->need_parse);
        self::assertSame('2804c0f4-70d1-4c95-a03c-ef3c7037addf', $queued->fresh()->doc_id);
        self::assertSame(true, $done->fresh()->completed_parse);
        self::assertTrue($done->fresh()->need_parse);
        self::assertSame('332407a7-9194-4116-9502-b07f387645e9', $done->fresh()->doc_id);
    }

    public function test_it_fills_missing_doc_id_for_existing_file_without_changing_completed_parse(): void
    {
        $category = $this->category($this->folderPath);
        $this->writeFile('existing.pdf', 'existing document');

        $existing = File::query()->create([
            'file_src' => 'existing.pdf',
            'id_file_category' => $category->id,
            'doc_id' => null,
            'completed_parse' => false,
        ]);

        (new FileCategoryFolderSyncService())->sync($category->id);

        $fresh = $existing->fresh();

        self::assertSame(false, $fresh->completed_parse);
        self::assertTrue($fresh->need_parse);
        self::assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', (string) $fresh->doc_id);
    }

    public function test_it_leaves_rows_for_missing_physical_files_untouched(): void
    {
        $category = $this->category($this->folderPath);
        $old = File::query()->create([
            'file_src' => 'removed.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => true,
        ]);

        $summary = (new FileCategoryFolderSyncService())->sync($category->id);

        self::assertSame(0, $summary['scanned']);
        self::assertSame(0, $summary['updated']);
        self::assertSame(1, File::query()->count());
        self::assertSame(true, $old->fresh()->completed_parse);
    }

    public function test_it_updates_file_need_parse_to_match_selected_category(): void
    {
        $category = $this->category($this->folderPath);
        $this->writeFile('existing.pdf', 'existing document');

        $existing = File::query()->create([
            'file_src' => 'existing.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => null,
            'need_parse' => false,
        ]);

        $category->forceFill(['need_parse' => true])->save();

        (new FileCategoryFolderSyncService())->sync($category->id);

        self::assertTrue((bool) $existing->fresh()->need_parse);
    }

    public function test_it_fails_when_folder_is_missing(): void
    {
        $category = $this->category($this->folderPath.'/missing');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('File category folder is not readable');

        (new FileCategoryFolderSyncService())->sync($category->id);
    }

    private function category(string $path): FileCategory
    {
        return FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => $path,
            'need_parse' => true,
        ]);
    }

    private function writeFile(string $relativePath, string $content): void
    {
        $path = $this->folderPath.'/'.$relativePath;
        $directory = dirname($path);

        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        file_put_contents($path, $content);
    }

    private function makeTempFolder(): string
    {
        $path = tempnam('/tmp', 'shared-folder-sync-');

        if ($path === false) {
            throw new \RuntimeException('Unable to create temporary folder.');
        }

        unlink($path);
        mkdir($path, 0777, true);

        return $path;
    }

    private function removeFolder(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($path);
    }
}
