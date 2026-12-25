<?php

namespace App\Core\Application\Support\Scaffolding;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use RuntimeException;

final class RelatedModelClassResolver
{
    /**
     * @var array<string, array<int, array{table:string,model_fqcn:string,model_namespace:string,model_short_name:string}>>
     */
    private ?array $modelIndex = null;

    public function __construct(
        private readonly Filesystem $files,
        private readonly ?string $basePath = null,
    ) {}

    /**
     * @param array<string, array{table:string,model_fqcn:string,model_namespace:string,model_short_name:string}> $plannedModels
     * @return array{table:string,model_fqcn:string,model_namespace:string,model_short_name:string}
     */
    public function resolve(
        string $foreignTable,
        string $sourceTable,
        string $relationName,
        array $plannedModels = [],
    ): array {
        $normalizedTable = $this->normalizeTable($foreignTable);

        if (array_key_exists($normalizedTable, $plannedModels)) {
            return $plannedModels[$normalizedTable];
        }

        $candidates = $this->modelIndex()[$normalizedTable] ?? [];

        if ($candidates === []) {
            throw new RuntimeException(sprintf(
                'Relasi [%s] pada tabel [%s] mengarah ke tabel [%s], tetapi model Eloquent target tidak ditemukan di app/Modules/*/Infrastructure/Eloquent.',
                $relationName,
                $sourceTable,
                $normalizedTable,
            ));
        }

        if (count($candidates) > 1) {
            throw new RuntimeException(sprintf(
                'Relasi [%s] pada tabel [%s] ambigu karena tabel [%s] memiliki lebih dari satu model target: %s.',
                $relationName,
                $sourceTable,
                $normalizedTable,
                implode(', ', array_map(static fn (array $candidate): string => $candidate['model_fqcn'], $candidates)),
            ));
        }

        return $candidates[0];
    }

    /**
     * @return array<string, array<int, array{table:string,model_fqcn:string,model_namespace:string,model_short_name:string}>>
     */
    private function modelIndex(): array
    {
        if ($this->modelIndex !== null) {
            return $this->modelIndex;
        }

        $index = [];
        $root = rtrim($this->basePath ?? base_path(), '/').'/app/Modules';

        if (! $this->files->isDirectory($root)) {
            return $this->modelIndex = [];
        }

        foreach ($this->files->allFiles($root) as $file) {
            $path = $file->getPathname();

            if (! str_contains(str_replace('\\', '/', $path), '/Infrastructure/Eloquent/')) {
                continue;
            }

            $model = $this->extractModelMetadata($this->files->get($path));

            if ($model === null) {
                continue;
            }

            $index[$model['table']][] = $model;
        }

        return $this->modelIndex = $index;
    }

    /**
     * @return array{table:string,model_fqcn:string,model_namespace:string,model_short_name:string}|null
     */
    private function extractModelMetadata(string $contents): ?array
    {
        if (! preg_match('/^\s*namespace\s+([^;]+);/m', $contents, $namespaceMatch)) {
            return null;
        }

        if (! preg_match('/^\s*(?:final\s+)?class\s+([A-Za-z_][A-Za-z0-9_]*)\b/m', $contents, $classMatch)) {
            return null;
        }

        if (! preg_match('/protected\s+(?:string\s+)?\$table\s*=\s*[\'"]([^\'"]+)[\'"]\s*;/m', $contents, $tableMatch)) {
            return null;
        }

        $namespace = trim((string) $namespaceMatch[1]);
        $class = trim((string) $classMatch[1]);
        $table = $this->normalizeTable((string) $tableMatch[1]);

        if ($namespace === '' || $class === '' || $table === '') {
            return null;
        }

        return [
            'table' => $table,
            'model_fqcn' => $namespace.'\\'.$class,
            'model_namespace' => $namespace,
            'model_short_name' => $class,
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
