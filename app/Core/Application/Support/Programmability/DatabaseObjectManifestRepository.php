<?php

namespace App\Core\Application\Support\Programmability;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;

final readonly class DatabaseObjectManifestRepository
{
    public function __construct(
        private Filesystem $files,
    ) {}

    public function write(DatabaseObjectManifest $manifest, string $path, bool $force = false): void
    {
        if ($this->files->exists($path) && ! $force) {
            throw new RuntimeException(sprintf('File manifest [%s] sudah ada. Gunakan --force untuk menimpa.', $path));
        }

        $this->files->ensureDirectoryExists(dirname($path));
        $json = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        if ($json === false) {
            throw new RuntimeException('Gagal membentuk JSON manifest object database.');
        }

        $this->files->put($path, $json."\n");
    }

    public function read(string $path): DatabaseObjectManifest
    {
        if (! $this->files->exists($path)) {
            throw new RuntimeException(sprintf('File manifest [%s] tidak ditemukan.', $path));
        }

        $decoded = json_decode($this->files->get($path), true);

        if (! is_array($decoded)) {
            throw new RuntimeException(sprintf('File manifest [%s] tidak valid.', $path));
        }

        return DatabaseObjectManifest::fromArray($decoded);
    }
}
