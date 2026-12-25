<?php

namespace App\Core\Application\Support\Scaffolding;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use RuntimeException;

final class ExistingModuleEloquentModelScanner
{
    public function __construct(
        private readonly Filesystem $files,
        private readonly ?string $basePath = null,
    ) {}

    /**
     * @return array<int, array{table:string,folder:?string,path:string,class:string}>
     */
    public function scan(string $module): array
    {
        $module = Str::studly(trim($module));

        if ($module === '') {
            throw new RuntimeException('Module name is required.');
        }

        $eloquentRoot = $this->eloquentRoot($module);

        if (! $this->files->isDirectory($eloquentRoot)) {
            throw new RuntimeException(sprintf(
                'Direktori Eloquent modul [%s] tidak ditemukan di [%s].',
                $module,
                $eloquentRoot,
            ));
        }

        $models = [];
        $seenTables = [];

        foreach ($this->files->allFiles($eloquentRoot) as $file) {
            $path = $file->getPathname();
            $metadata = $this->extractModelMetadata($this->files->get($path));

            if ($metadata === null) {
                continue;
            }

            $relativePath = str_replace('\\', '/', ltrim(Str::after($path, rtrim($eloquentRoot, DIRECTORY_SEPARATOR)), '/\\'));
            $folder = dirname($relativePath);
            $normalizedFolder = $folder === '.' ? null : str_replace('\\', '/', trim($folder, '/'));
            $table = $this->normalizeTable($metadata['table']);

            if (isset($seenTables[$table])) {
                throw new RuntimeException(sprintf(
                    'Model Eloquent modul [%s] ambigu karena tabel [%s] dipakai lebih dari satu file: [%s] dan [%s].',
                    $module,
                    $table,
                    $seenTables[$table],
                    $path,
                ));
            }

            $seenTables[$table] = $path;
            $models[] = [
                'table' => $table,
                'folder' => $normalizedFolder,
                'path' => $path,
                'class' => $metadata['class'],
            ];
        }

        usort($models, static function (array $left, array $right): int {
            $folderComparison = strcmp((string) ($left['folder'] ?? ''), (string) ($right['folder'] ?? ''));

            if ($folderComparison !== 0) {
                return $folderComparison;
            }

            return strcmp($left['table'], $right['table']);
        });

        return $models;
    }

    private function eloquentRoot(string $module): string
    {
        return rtrim($this->basePath ?? base_path(), DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR.'app'
            .DIRECTORY_SEPARATOR.'Modules'
            .DIRECTORY_SEPARATOR.$module
            .DIRECTORY_SEPARATOR.'Infrastructure'
            .DIRECTORY_SEPARATOR.'Eloquent';
    }

    /**
     * @return array{table:string,class:string}|null
     */
    private function extractModelMetadata(string $contents): ?array
    {
        if (preg_match('/^\s*(?:abstract\s+)?(?:final\s+)?(?:trait|interface)\s+/m', $contents) === 1) {
            return null;
        }

        if (! preg_match('/^\s*(?:final\s+)?class\s+([A-Za-z_][A-Za-z0-9_]*)\b/m', $contents, $classMatch)) {
            return null;
        }

        if (! preg_match('/protected\s+(?:string\s+)?\$table\s*=\s*[\'"]([^\'"]+)[\'"]\s*;/m', $contents, $tableMatch)) {
            return null;
        }

        $class = trim((string) $classMatch[1]);
        $table = $this->normalizeTable((string) $tableMatch[1]);

        if ($class === '' || $table === '') {
            return null;
        }

        return [
            'table' => $table,
            'class' => $class,
        ];
    }

    private function normalizeTable(string $table): string
    {
        $table = trim($table);

        if ($table === '') {
            return '';
        }

        return str_contains($table, '.')
            ? (string) Str::afterLast($table, '.')
            : $table;
    }
}
