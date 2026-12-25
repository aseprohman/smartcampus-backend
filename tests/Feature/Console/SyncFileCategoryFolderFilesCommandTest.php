<?php

namespace Tests\Feature\Console;

use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\FileCategory;
use Tests\Support\SharedDocumentsDatabase;
use Tests\TestCase;

final class SyncFileCategoryFolderFilesCommandTest extends TestCase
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

    public function test_command_syncs_category_folder_and_prints_summary(): void
    {
        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => $this->folderPath,
            'need_parse' => true,
        ]);

        $this->writeFile('hukum-unej.pdf', 'document one');
        $this->writeFile('sub/fakultas.pdf', 'document two');

        $this->artisan('shared:documents:sync-folder-files', [
            'id_file_category' => $category->id,
        ])
            ->expectsOutputToContain('File category folder sync completed.')
            ->expectsOutputToContain('category id: '.$category->id)
            ->expectsOutputToContain('category path: '.$this->folderPath)
            ->expectsOutputToContain('scan folder path: '.$this->folderPath)
            ->expectsOutputToContain('scanned files: 2')
            ->expectsOutputToContain('inserted files: 2')
            ->expectsOutputToContain('updated files: 0')
            ->expectsOutputToContain('failed files: 0')
            ->assertExitCode(0);

        self::assertSame(2, File::query()->count());
        self::assertSame([
            'hukum-unej.pdf',
            'sub/fakultas.pdf',
        ], File::query()->orderBy('file_src')->pluck('file_src')->all());
    }

    public function test_command_returns_failure_when_category_is_missing(): void
    {
        $this->artisan('shared:documents:sync-folder-files', [
            'id_file_category' => 999,
        ])
            ->expectsOutputToContain('File category 999 was not found.')
            ->assertExitCode(1);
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
        $path = tempnam('/tmp', 'shared-folder-command-');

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
