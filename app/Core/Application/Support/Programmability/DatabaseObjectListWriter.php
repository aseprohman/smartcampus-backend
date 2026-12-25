<?php

namespace App\Core\Application\Support\Programmability;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;

final readonly class DatabaseObjectListWriter
{
    public function __construct(
        private Filesystem $files,
    ) {}

    public function write(DatabaseObjectManifest $manifest, string $path, bool $force = false): void
    {
        if ($this->files->exists($path) && ! $force) {
            throw new RuntimeException(sprintf('File daftar [%s] sudah ada. Gunakan --force untuk menimpa.', $path));
        }

        $this->files->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $this->render($manifest));
    }

    private function render(DatabaseObjectManifest $manifest): string
    {
        $lines = [
            sprintf('module: %s', $manifest->module),
            sprintf('folder: %s', $manifest->folder ?? '-'),
            sprintf('connection: %s', $manifest->connection ?? '-'),
            sprintf('schema: %s', $manifest->schema),
            sprintf('generated_at: %s', $manifest->generatedAt->format(DATE_ATOM)),
            '',
        ];

        foreach ($manifest->objects as $object) {
            $depends = $object->dependsOn === [] ? '-' : implode(',', $object->dependsOn);
            $external = $object->externalDependencies === [] ? '-' : implode(', ', $object->externalDependencies);
            $label = $object->type === 'trigger'
                ? sprintf(
                    '%s %s on %s.%s',
                    $object->type,
                    $object->qualifiedName,
                    $object->tableSchema ?? $object->schema,
                    $object->tableName ?? ''
                )
                : sprintf('%s %s', $object->type, $object->qualifiedName);

            $lines[] = sprintf(
                '[%d] %s | depends: %s | external: %s',
                $object->manifestNumber,
                $label,
                $depends,
                $external
            );
        }

        return implode("\n", $lines)."\n";
    }
}
