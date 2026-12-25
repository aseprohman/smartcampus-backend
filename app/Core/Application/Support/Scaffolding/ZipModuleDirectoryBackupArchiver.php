<?php

namespace App\Core\Application\Support\Scaffolding;

use Illuminate\Filesystem\Filesystem;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use ZipArchive;

final class ZipModuleDirectoryBackupArchiver implements ModuleDirectoryBackupArchiverInterface
{
    public function __construct(
        private readonly Filesystem $files,
    ) {}

    public function create(string $destinationZipPath, array $directories, string $basePath): void
    {
        $parentDirectory = dirname($destinationZipPath);
        $this->files->ensureDirectoryExists($parentDirectory);

        $zip = new ZipArchive();
        $openResult = $zip->open($destinationZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        if ($openResult !== true) {
            throw new RuntimeException(sprintf('Gagal membuat file backup ZIP [%s].', $destinationZipPath));
        }

        $basePath = rtrim($basePath, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;

        try {
            foreach ($directories as $directory) {
                if (! $this->files->isDirectory($directory)) {
                    continue;
                }

                $this->addDirectoryToZip($zip, $directory, $basePath);
            }
        } catch (\Throwable $throwable) {
            $zip->close();
            $this->files->delete($destinationZipPath);

            throw $throwable;
        }

        $zip->close();
    }

    private function addDirectoryToZip(ZipArchive $zip, string $directory, string $basePath): void
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        $relativeDirectory = $this->relativePath($directory, $basePath);
        $zip->addEmptyDir($relativeDirectory);

        /** @var SplFileInfo $item */
        foreach ($iterator as $item) {
            $path = $item->getPathname();
            $relativePath = $this->relativePath($path, $basePath);

            if ($item->isDir()) {
                $zip->addEmptyDir($relativePath);

                continue;
            }

            if (! $zip->addFile($path, $relativePath)) {
                throw new RuntimeException(sprintf('Gagal menambahkan [%s] ke file backup ZIP.', $path));
            }
        }
    }

    private function relativePath(string $path, string $basePath): string
    {
        return ltrim(str_replace('\\', '/', substr($path, strlen($basePath))), '/');
    }
}
