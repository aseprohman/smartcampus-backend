<?php

namespace App\Core\Application\Support\Patching;

use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use RuntimeException;

final class ModuleFormRequestValidationPatcher
{
    public function __construct(
        private readonly SchemaInspectorInterface $inspector,
        private readonly Filesystem $files,
        private readonly ?string $basePath = null,
    ) {}

    public function patchModule(string $module, bool $dryRun = false, ?string $connection = null): ModuleFormRequestValidationPatchResult
    {
        $module = Str::studly(trim($module));

        if ($module === '') {
            throw new RuntimeException('Module name is required.');
        }

        $requestPath = $this->basePath().'/app/Modules/'.$module.'/Presentation/Http/Requests';
        $eloquentPath = $this->basePath().'/app/Modules/'.$module.'/Infrastructure/Eloquent';

        if (! $this->files->isDirectory($requestPath)) {
            throw new RuntimeException(sprintf('Request directory for module [%s] was not found.', $module));
        }

        if (! $this->files->isDirectory($eloquentPath)) {
            throw new RuntimeException(sprintf('Eloquent directory for module [%s] was not found.', $module));
        }

        $tableMap = $this->buildEntityTableMap($eloquentPath);
        $result = new ModuleFormRequestValidationPatchResult();

        foreach ($this->files->files($requestPath) as $file) {
            if (strtolower($file->getExtension()) !== 'php') {
                continue;
            }

            $path = $file->getPathname();
            $filename = $file->getFilename();
            $requestKind = $this->resolveRequestKind($filename);

            if ($requestKind === null) {
                $result->addSkipped($path);

                continue;
            }

            $entity = $this->resolveEntityName($filename, $requestKind);
            $table = $entity !== null ? ($tableMap[$entity] ?? null) : null;

            if ($table === null || ! $this->inspector->hasTable($table, $connection)) {
                $result->addSkipped($path);

                continue;
            }

            $schema = $this->inspector->inspectTable($table, $connection);
            $columnMap = [];
            $primaryColumns = [];

            foreach ($schema['columns'] as $column) {
                $columnMap[(string) ($column['name'] ?? '')] = $column;
            }

            foreach ($schema['indexes'] as $index) {
                if (($index['primary'] ?? false) === true) {
                    $primaryColumns = array_map(static fn (mixed $column): string => (string) $column, (array) ($index['columns'] ?? []));
                    break;
                }
            }

            $updated = $this->patchRequestContents(
                $this->files->get($path),
                $requestKind,
                $columnMap,
                $primaryColumns,
            );

            if ($updated === $this->files->get($path)) {
                $result->addSkipped($path);

                continue;
            }

            if ($dryRun) {
                $result->addPlanned($path);

                continue;
            }

            $this->files->put($path, $updated);
            $result->addWritten($path);
        }

        return $result;
    }

    private function basePath(): string
    {
        return $this->basePath ?? base_path();
    }

    /**
     * @return array<string, string>
     */
    private function buildEntityTableMap(string $eloquentPath): array
    {
        $map = [];

        foreach ($this->files->files($eloquentPath) as $file) {
            if (strtolower($file->getExtension()) !== 'php') {
                continue;
            }

            $contents = $this->files->get($file->getPathname());

            if (! preg_match('/class\s+([A-Za-z0-9_]+)\s+extends\s+Model/', $contents, $classMatches)) {
                continue;
            }

            if (! preg_match('/protected\s+\$table\s*=\s*\'([^\']+)\'\s*;/', $contents, $tableMatches)) {
                continue;
            }

            $map[(string) $classMatches[1]] = (string) $tableMatches[1];
        }

        return $map;
    }

    private function resolveRequestKind(string $filename): ?string
    {
        return match (true) {
            str_starts_with($filename, 'Store') => 'store',
            str_starts_with($filename, 'Update') => 'update',
            str_starts_with($filename, 'BulkUpsert') => 'bulk',
            default => null,
        };
    }

    private function resolveEntityName(string $filename, string $kind): ?string
    {
        $prefix = match ($kind) {
            'store' => 'Store',
            'update' => 'Update',
            'bulk' => 'BulkUpsert',
            default => null,
        };

        if ($prefix === null || ! str_ends_with($filename, 'Request.php')) {
            return null;
        }

        return Str::before(Str::after($filename, $prefix), 'Request.php');
    }

    /**
     * @param array<string, array<string, mixed>> $columnMap
     * @param array<int, string> $primaryColumns
     */
    private function patchRequestContents(string $contents, string $kind, array $columnMap, array $primaryColumns): string
    {
        $pattern = match ($kind) {
            'bulk' => "/^(\\s*)'items\\.\\*\\.([A-Za-z0-9_]+)'\\s*=>\\s*\\[(.*?)\\],\\s*$/m",
            default => "/^(\\s*)'([A-Za-z0-9_]+)'\\s*=>\\s*\\[(.*?)\\],\\s*$/m",
        };

        $updated = preg_replace_callback($pattern, function (array $matches) use ($kind, $columnMap, $primaryColumns): string {
            $indent = (string) $matches[1];
            $field = (string) $matches[2];
            $body = (string) $matches[3];

            if (! array_key_exists($field, $columnMap) || in_array($field, $primaryColumns, true) || str_contains($body, "'prohibited'")) {
                return $matches[0];
            }

            $column = $columnMap[$field];
            $nullable = (bool) ($column['nullable'] ?? false);
            $hasDefault = array_key_exists('default', $column) && $column['default'] !== null;

            $remaining = preg_replace(
                "/(?:(?:^|,)\\s*'(?:required|sometimes|nullable)'\\s*)/",
                '',
                $body
            );

            if (! is_string($remaining)) {
                return $matches[0];
            }

            $remaining = trim($remaining);
            $remaining = trim($remaining, ',');
            $remaining = preg_replace('/,\s*,+/', ',', $remaining) ?? $remaining;
            $remaining = trim($remaining, ', ');

            $prefixRules = match ($kind) {
                'store' => ! $nullable && ! $hasDefault ? ["'required'"] : array_values(array_filter([
                    "'sometimes'",
                    $nullable ? "'nullable'" : null,
                ])),
                'update' => array_values(array_filter([
                    "'sometimes'",
                    $nullable ? "'nullable'" : null,
                ])),
                'bulk' => array_values(array_filter([
                    "'sometimes'",
                    $nullable ? "'nullable'" : null,
                ])),
                default => [],
            };

            $parts = array_values(array_filter(array_merge(
                $prefixRules,
                $remaining === '' ? [] : [$remaining],
            ), static fn (mixed $part): bool => is_string($part) && trim($part) !== ''));

            return sprintf(
                "%s'%s' => [%s],",
                $indent,
                $kind === 'bulk' ? 'items.*.'.$field : $field,
                implode(', ', $parts)
            );
        }, $contents);

        if (! is_string($updated)) {
            throw new RuntimeException('Unable to patch request contents.');
        }

        return $updated;
    }
}
