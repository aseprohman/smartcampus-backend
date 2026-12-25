<?php

namespace App\Core\Application\Support\Patching;

use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use RuntimeException;

final class EloquentLabelPatchService
{
    public function __construct(
        private readonly SchemaInspectorInterface $inspector,
        private readonly Filesystem $files,
        private readonly ?string $basePath = null,
    ) {}

    public function patch(string $table, string $fieldExpression, bool $dryRun = false): EloquentLabelPatchResult
    {
        $normalizedTable = $this->normalizeTable($table);
        $fields = $this->parseFields($fieldExpression);
        $this->assertPhysicalSchemaExists($normalizedTable, $fields);
        $model = $this->resolveModel($normalizedTable);
        $resourcePath = $this->resolveResourcePath($model);

        $modelContents = $this->files->get($model['path']);
        $resourceContents = $this->files->get($resourcePath);

        $updatedModel = $this->patchModelContents($modelContents, $fields);
        $updatedResource = $this->patchResourceContents($resourceContents);

        $result = new EloquentLabelPatchResult();

        $this->storePatchedFile(
            path: $model['path'],
            original: $modelContents,
            updated: $updatedModel,
            dryRun: $dryRun,
            result: $result,
        );

        $this->storePatchedFile(
            path: $resourcePath,
            original: $resourceContents,
            updated: $updatedResource,
            dryRun: $dryRun,
            result: $result,
        );

        return $result;
    }

    private function basePath(): string
    {
        return $this->basePath ?? base_path();
    }

    private function moduleRoot(): string
    {
        return $this->basePath().'/app/Modules';
    }

    private function normalizeTable(string $table): string
    {
        $table = trim($table);

        if ($table === '') {
            throw new RuntimeException('Table name is required.');
        }

        return str_contains($table, '.')
            ? (string) Str::afterLast($table, '.')
            : $table;
    }

    /**
     * @return array<int, string>
     */
    private function parseFields(string $fieldExpression): array
    {
        $tokens = array_values(array_filter(
            array_map(static fn (string $field): string => trim($field), explode('-', $fieldExpression)),
            static fn (string $field): bool => $field !== '',
        ));

        if ($tokens === []) {
            throw new RuntimeException('Field expression must contain at least one field.');
        }

        foreach ($tokens as $field) {
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $field) !== 1) {
                throw new RuntimeException(sprintf(
                    'Invalid field token [%s]. Use only valid PHP/Laravel attribute names separated by "-".',
                    $field,
                ));
            }
        }

        return $tokens;
    }

    /**
     * @param array<int, string> $fields
     */
    private function assertPhysicalSchemaExists(string $table, array $fields): void
    {
        if (! $this->inspector->hasTable($table)) {
            throw new RuntimeException(sprintf(
                'Tabel [%s] tidak ditemukan di schema fisik database aktif.',
                $table,
            ));
        }

        $missingFields = array_values(array_filter(
            $fields,
            fn (string $field): bool => ! $this->inspector->hasColumn($table, $field),
        ));

        if ($missingFields === []) {
            return;
        }

        throw new RuntimeException(sprintf(
            'Field %s tidak ditemukan pada tabel [%s] di schema fisik database aktif.',
            implode(', ', array_map(static fn (string $field): string => '['.$field.']', $missingFields)),
            $table,
        ));
    }

    /**
     * @return array{module:string,folder:?string,path:string,class:string,table:string}
     */
    private function resolveModel(string $table): array
    {
        $root = $this->moduleRoot();

        if (! $this->files->isDirectory($root)) {
            throw new RuntimeException(sprintf('Modules directory was not found at [%s].', $root));
        }

        $matches = [];

        foreach ($this->files->directories($root) as $modulePath) {
            $module = basename($modulePath);
            $eloquentRoot = $modulePath.'/Infrastructure/Eloquent';

            if (! $this->files->isDirectory($eloquentRoot)) {
                continue;
            }

            foreach ($this->files->allFiles($eloquentRoot) as $file) {
                if (strtolower($file->getExtension()) !== 'php') {
                    continue;
                }

                $metadata = $this->extractModelMetadata(
                    module: $module,
                    eloquentRoot: $eloquentRoot,
                    path: $file->getPathname(),
                    contents: $this->files->get($file->getPathname()),
                );

                if ($metadata === null || $metadata['table'] !== $table) {
                    continue;
                }

                $matches[] = $metadata;
            }
        }

        if ($matches === []) {
            throw new RuntimeException(sprintf('No Eloquent model found for table [%s].', $table));
        }

        if (count($matches) > 1) {
            throw new RuntimeException(sprintf(
                'Eloquent model for table [%s] is ambiguous: %s',
                $table,
                implode(', ', array_map(static fn (array $match): string => $match['path'], $matches)),
            ));
        }

        return $matches[0];
    }

    /**
     * @return array{module:string,folder:?string,path:string,class:string,table:string}|null
     */
    private function extractModelMetadata(string $module, string $eloquentRoot, string $path, string $contents): ?array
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

        $relativePath = str_replace('\\', '/', ltrim(Str::after($path, rtrim($eloquentRoot, DIRECTORY_SEPARATOR)), '/\\'));
        $folder = dirname($relativePath);

        return [
            'module' => $module,
            'folder' => $folder === '.' ? null : trim($folder, '/'),
            'path' => $path,
            'class' => trim((string) $classMatch[1]),
            'table' => $this->normalizeTable((string) $tableMatch[1]),
        ];
    }

    /**
     * @param array{module:string,folder:?string,path:string,class:string,table:string} $model
     */
    private function resolveResourcePath(array $model): string
    {
        $resourceRoot = $this->moduleRoot().'/'.$model['module'].'/Presentation/Http/Resources';

        if (! $this->files->isDirectory($resourceRoot)) {
            throw new RuntimeException(sprintf(
                'Resource directory for module [%s] was not found at [%s].',
                $model['module'],
                $resourceRoot,
            ));
        }

        $resourceFilename = $model['class'].'Resource.php';
        $expectedPath = $resourceRoot.($model['folder'] !== null ? '/'.$model['folder'] : '').'/'.$resourceFilename;

        if ($this->files->exists($expectedPath)) {
            return $expectedPath;
        }

        $matches = [];

        foreach ($this->files->allFiles($resourceRoot) as $file) {
            if ($file->getFilename() === $resourceFilename) {
                $matches[] = $file->getPathname();
            }
        }

        if ($matches === []) {
            throw new RuntimeException(sprintf(
                'Resource [%s] for model [%s] was not found.',
                $resourceFilename,
                $model['class'],
            ));
        }

        if (count($matches) > 1) {
            throw new RuntimeException(sprintf(
                'Resource [%s] for model [%s] is ambiguous: %s',
                $resourceFilename,
                $model['class'],
                implode(', ', $matches),
            ));
        }

        return $matches[0];
    }

    /**
     * @param array<int, string> $fields
     */
    private function patchModelContents(string $contents, array $fields): string
    {
        $updated = $this->upsertAppendsProperty($contents);
        $updated = $this->upsertLabelAccessor($updated, $fields);

        return preg_replace("/\n{3,}/", "\n\n", $updated) ?? $updated;
    }

    private function upsertAppendsProperty(string $contents): string
    {
        if (preg_match('/protected\s+\$appends\s*=\s*\[(.*?)\];/s', $contents, $matches, PREG_OFFSET_CAPTURE) === 1) {
            $fullMatch = $matches[0][0];
            $offset = $matches[0][1];
            $body = $matches[1][0];
            preg_match_all('/[\'"]([^\'"]+)[\'"]/', $body, $valueMatches);
            $values = array_values(array_unique(array_map(static fn (string $value): string => trim($value), $valueMatches[1] ?? [])));

            if (! in_array('label', $values, true)) {
                $values[] = 'label';
            }

            $replacement = $this->renderArrayProperty('appends', $values);

            return substr($contents, 0, $offset).$replacement.substr($contents, $offset + strlen($fullMatch));
        }

        $property = "\n    ".$this->renderArrayProperty('appends', ['label'])."\n";
        $anchorPatterns = [
            '/(protected\s+\$hidden\s*=\s*\[[\s\S]*?\];)/',
            '/(protected\s+\$fillable\s*=\s*\[[\s\S]*?\];)/',
            '/(protected\s+\$table\s*=\s*[\'"][^\'"]+[\'"]\s*;)/',
        ];

        foreach ($anchorPatterns as $pattern) {
            if (preg_match($pattern, $contents) === 1) {
                $updated = preg_replace($pattern, '$1'.$property, $contents, 1);

                if (is_string($updated)) {
                    return $updated;
                }
            }
        }

        throw new RuntimeException('Unable to locate insertion point for $appends property.');
    }

    /**
     * @param array<int, string> $fields
     */
    private function upsertLabelAccessor(string $contents, array $fields): string
    {
        $accessor = $this->renderLabelAccessor($fields);
        $pattern = '/\n\s*public function getLabelAttribute\s*\([^)]*\)\s*\{[\s\S]*?\n\s*\}\n(?=\s*(?:protected|public)\s+function|\s*\})/s';

        if (preg_match($pattern, $contents) === 1) {
            $updated = preg_replace($pattern, "\n\n".$accessor."\n", $contents, 1);

            if (! is_string($updated)) {
                throw new RuntimeException('Unable to replace getLabelAttribute accessor.');
            }

            return $updated;
        }

        if (preg_match('/\n\s*protected function casts\s*\(/', $contents, $matches, PREG_OFFSET_CAPTURE) === 1) {
            $offset = $matches[0][1];

            return substr($contents, 0, $offset)."\n\n".$accessor."\n".substr($contents, $offset);
        }

        $classEnd = strrpos($contents, "\n}");

        if ($classEnd === false) {
            throw new RuntimeException('Unable to locate class end for getLabelAttribute insertion.');
        }

        return substr($contents, 0, $classEnd)."\n\n".$accessor."\n".substr($contents, $classEnd);
    }

    private function patchResourceContents(string $contents): string
    {
        if (preg_match("/'label'\s*=>\s*\\\$this->resource->label\b/", $contents) === 1) {
            return $contents;
        }

        $labelLine = "            'label' => \$this->resource->label,\n";

        if (preg_match("/^(\s*)'created_at'\s*=>/m", $contents, $matches, PREG_OFFSET_CAPTURE) === 1) {
            $offset = $matches[0][1];

            return substr($contents, 0, $offset).$labelLine.substr($contents, $offset);
        }

        if (preg_match("/^\s*\];/m", $contents, $matches, PREG_OFFSET_CAPTURE) === 1) {
            $offset = $matches[0][1];

            return substr($contents, 0, $offset).$labelLine.substr($contents, $offset);
        }

        throw new RuntimeException('Unable to locate resource array insertion point for label.');
    }

    /**
     * @param array<int, string> $values
     */
    private function renderArrayProperty(string $property, array $values): string
    {
        $lines = array_map(
            static fn (string $value): string => "        '{$value}',",
            $values,
        );

        return sprintf(
            "protected \$%s = [\n%s\n    ];",
            $property,
            implode("\n", $lines),
        );
    }

    /**
     * @param array<int, string> $fields
     */
    private function renderLabelAccessor(array $fields): string
    {
        $expression = implode(" . ' - ' . ", array_map(
            static fn (string $field): string => '$this->'.$field,
            $fields,
        ));

        return implode("\n", [
            '    public function getLabelAttribute()',
            '    {',
            '        return '.$expression.';',
            '    }',
        ]);
    }

    private function storePatchedFile(
        string $path,
        string $original,
        string $updated,
        bool $dryRun,
        EloquentLabelPatchResult $result,
    ): void {
        if ($updated === $original) {
            $result->addSkipped($path.' (already up to date)');

            return;
        }

        if ($dryRun) {
            $result->addPlanned($path);

            return;
        }

        $this->files->put($path, $updated);
        $result->addWritten($path);
    }
}
