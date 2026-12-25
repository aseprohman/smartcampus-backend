<?php

namespace App\Core\Application\Support\Scaffolding;

interface ModuleDirectoryBackupArchiverInterface
{
    /**
     * @param array<int, string> $directories
     */
    public function create(string $destinationZipPath, array $directories, string $basePath): void;
}
