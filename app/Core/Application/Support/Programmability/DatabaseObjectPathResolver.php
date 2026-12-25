<?php

namespace App\Core\Application\Support\Programmability;

use Illuminate\Support\Str;
use RuntimeException;

final readonly class DatabaseObjectPathResolver
{
    public function __construct(
        private ?string $basePath = null,
    ) {}

    public function normalizeFolder(?string $folder): ?string
    {
        $folder = trim((string) $folder);

        if ($folder === '') {
            return null;
        }

        $segments = preg_split('#/+?#', str_replace('\\', '/', $folder)) ?: [];
        $normalized = [];

        foreach ($segments as $segment) {
            $segment = trim($segment);

            if ($segment === '') {
                throw new RuntimeException('Option --folder hanya boleh berisi segmen folder yang dipisahkan slash.');
            }

            $slug = Str::kebab($segment);

            if ($slug === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
                throw new RuntimeException('Option --folder hanya boleh berisi segmen folder yang dipisahkan slash.');
            }

            $normalized[] = Str::studly($slug);
        }

        return implode('/', $normalized);
    }

    public function migrationDirectory(string $module, ?string $folder): string
    {
        $path = $this->basePath().'/app/Modules/'.$module.'/Infrastructure/Migrations';

        if ($folder !== null && trim($folder) !== '') {
            $path .= '/'.trim($folder, '/');
        }

        return $path;
    }

    public function programmabilityDirectory(string $module, ?string $folder): string
    {
        $path = $this->basePath().'/tmp/db-objects/'.$module;

        if ($folder !== null && trim($folder) !== '') {
            $path .= '/'.trim($folder, '/');
        }

        return $path;
    }

    public function folderSlug(string $module, ?string $folder): string
    {
        if ($folder === null || trim($folder) === '') {
            return Str::snake($module);
        }

        $segments = preg_split('#/+?#', str_replace('\\', '/', $folder)) ?: [];

        return implode('_', array_map(
            static fn (string $segment): string => Str::snake(trim($segment)),
            array_values(array_filter($segments, static fn (string $segment): bool => trim($segment) !== ''))
        ));
    }

    private function basePath(): string
    {
        return $this->basePath ?? base_path();
    }
}
