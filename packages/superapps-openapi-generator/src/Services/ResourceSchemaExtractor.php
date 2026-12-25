<?php

declare(strict_types=1);

namespace Superapps\OpenApiGenerator\Services;

use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use ReflectionException;
use ReflectionClass;
use ReflectionMethod;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;

final class ResourceSchemaExtractor
{
    /** @var array<string, array<string, array<string,mixed>>> */
    private array $columnMapCache = [];

    public function __construct(
        private readonly SchemaInspectorInterface $inspector,
    ) {}

    /** @return array{class:string,collection:bool}|null */
    public function detectResourceUsageFromController(ReflectionMethod $method): ?array
    {
        $file = $method->getFileName();
        if (! $file || ! is_file($file)) {
            return null;
        }

        $source = file_get_contents($file) ?: '';
        $slice = $this->methodSource($source, $method->getStartLine(), $method->getEndLine());

        $patterns = [
            '/([A-Z][A-Za-z0-9_\\\\]+Resource)::collection\s*\(/' => true,
            '/([A-Z][A-Za-z0-9_\\\\]+Resource)::make\s*\(/' => false,
            '/new\s+([A-Z][A-Za-z0-9_\\\\]+Resource)\s*\(/' => false,
            '/new\s+([A-Z][A-Za-z0-9_\\\\]+Collection)\s*\(/' => true,
        ];

        foreach ($patterns as $pattern => $collection) {
            if (preg_match($pattern, $slice, $m)) {
                return [
                    'class' => $this->resolveClass($method->getDeclaringClass()->getName(), $m[1]),
                    'collection' => $collection,
                ];
            }
        }

        return null;
    }

    public function detectResourceFromController(ReflectionMethod $method): ?string
    {
        return $this->detectResourceUsageFromController($method)['class'] ?? null;
    }

    /** @return array<string,mixed> */
    public function schema(string $resourceClass, array $visited = []): array
    {
        if (in_array($resourceClass, $visited, true)) {
            return [
                'type' => 'object',
                'additionalProperties' => false,
                'x-source-resource' => $resourceClass,
            ];
        }

        $properties = [];
        $file = class_exists($resourceClass) ? (new ReflectionClass($resourceClass))->getFileName() : null;
        $modelClass = $this->resolveModelClass($resourceClass);
        $visited[] = $resourceClass;

        if ($file && is_file($file)) {
            $source = file_get_contents($file) ?: '';
            $properties = $this->propertiesFromResourceSource($resourceClass, $source, $modelClass, $visited);
        }

        if ($properties === []) {
            $properties = [
                'id' => ['type' => 'string', 'example' => 'id_value'],
            ];
        }

        $schema = [
            'type' => 'object',
            'properties' => $properties,
            'additionalProperties' => false,
            'x-source-resource' => $resourceClass,
        ];

        return $this->mergeSchemaOverride($resourceClass, $schema);
    }

    private function methodSource(string $source, int $startLine, int $endLine): string
    {
        $lines = explode("\n", $source);
        return implode("\n", array_slice($lines, max(0, $startLine - 1), max(0, $endLine - $startLine + 1)));
    }

    /** @return array<string,array<string,mixed>> */
    private function propertiesFromResourceSource(string $resourceClass, string $source, ?string $modelClass = null, array $visited = []): array
    {
        $properties = [];
        $methodSource = $this->stripPhpComments($this->resourceMethodSource($resourceClass, 'toArray') ?: $source);
        $modelMetadata = $this->modelMetadata($modelClass);

        if (preg_match_all('/[\'\"]([a-zA-Z_][a-zA-Z0-9_\.\-]*)[\'\"]\s*=>\s*(\[[^\]]*\]|[^,\n]+)/', $methodSource, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $field = $match[1];
                if ($this->isSensitive($field)) {
                    continue;
                }
                $properties[$field] = $this->guessFieldSchema(
                    $field,
                    trim((string) ($match[2] ?? '')),
                    $modelMetadata,
                    $modelClass,
                    $visited
                );
            }
        }

        return $properties;
    }

    private function stripPhpComments(string $source): string
    {
        if ($source === '') {
            return '';
        }

        $result = '';

        foreach (token_get_all("<?php\n".$source) as $token) {
            if (is_string($token)) {
                $result .= $token;
                continue;
            }

            [$id, $text] = $token;

            if (in_array($id, [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            $result .= $text;
        }

        return preg_replace('/^<\?php\s*/', '', $result, 1) ?? $source;
    }

    private function resourceMethodSource(string $resourceClass, string $method): ?string
    {
        if (! class_exists($resourceClass) || ! method_exists($resourceClass, $method)) {
            return null;
        }

        $reflection = new ReflectionMethod($resourceClass, $method);
        $file = $reflection->getFileName();
        if (! $file || ! is_file($file)) {
            return null;
        }

        $source = file_get_contents($file) ?: '';
        return $this->methodSource($source, $reflection->getStartLine(), $reflection->getEndLine());
    }

    /** @param array{casts:array<string,string>,keyType:?string,incrementing:bool,fillable:array<int,string>,appends:array<int,string>,column_map:array<string,array<string,mixed>>}|null $modelMetadata
     *  @return array<string,mixed>
     */
    private function guessFieldSchema(string $field, string $valueSource, ?array $modelMetadata = null, ?string $modelClass = null, array $visited = []): array
    {
        $lower = strtolower($field);
        $modelField = $this->directResourceField($valueSource);

        if ($valueSource !== '' && str_starts_with($valueSource, '[')) {
            return $this->schemaFromArrayLiteral($valueSource);
        }

        if ($modelField !== null) {
            $schema = $this->schemaFromModelMetadata($field, $modelField, $modelMetadata);
            if ($schema !== null) {
                return $schema;
            }

            $relationSchema = $this->schemaFromRelationMetadata($modelField, $modelClass, $visited);
            if ($relationSchema !== null) {
                return $relationSchema;
            }
        }

        if (str_contains($valueSource, 'whenLoaded(') || str_contains($valueSource, '::collection(')) {
            return ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false]];
        }
        if (str_contains($valueSource, 'when(') || str_contains($valueSource, 'mergeWhen(')) {
            return ['type' => ['string', 'number', 'boolean', 'object', 'array', 'null']];
        }
        if (str_ends_with($lower, '_at')) {
            return ['type' => ['string', 'null'], 'format' => 'date-time'];
        }
        if (str_contains($lower, 'date')) {
            return ['type' => ['string', 'null'], 'format' => 'date'];
        }
        if (str_starts_with($lower, 'is_') || str_starts_with($lower, 'has_') || str_starts_with($lower, 'can_')) {
            return ['type' => 'boolean'];
        }
        if (str_ends_with($lower, '_count') || str_starts_with($lower, 'total')) {
            return ['type' => 'integer'];
        }
        if ($lower === 'email') {
            return ['type' => 'string', 'format' => 'email'];
        }
        if ($lower === 'id') {
            return ['type' => 'integer'];
        }
        if (str_ends_with($lower, '_id')) {
            return ['type' => ['integer', 'string', 'null']];
        }
        if ($this->looksLikeStringField($lower)) {
            return ['type' => ['string', 'null']];
        }

        return ['type' => ['string', 'null']];
    }

    private function directResourceField(string $valueSource): ?string
    {
        $patterns = [
            '/^\$this->resource->([a-zA-Z_][a-zA-Z0-9_]*)$/',
            '/^\$this->([a-zA-Z_][a-zA-Z0-9_]*)$/',
            '/^\$this->resource->([a-zA-Z_][a-zA-Z0-9_]*)\?->toDateString\(\)$/',
            '/^\$this->resource->([a-zA-Z_][a-zA-Z0-9_]*)->toDateString\(\)$/',
            '/^\$this->resource\[\s*[\'"]([a-zA-Z_][a-zA-Z0-9_]*)[\'"]\s*\]$/',
            '/^data_get\(\s*\$this->resource\s*,\s*[\'"]([a-zA-Z_][a-zA-Z0-9_]*)[\'"]\s*\)$/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, trim($valueSource), $matches) === 1) {
                return $matches[1];
            }
        }

        return null;
    }

    /** @return array<string,mixed>|null */
    private function schemaFromModelMetadata(string $field, string $modelField, ?array $modelMetadata): ?array
    {
        $lower = strtolower($field);
        $column = $modelMetadata['column_map'][$modelField] ?? null;

        if ($lower === 'id' && $modelMetadata !== null) {
            return ['type' => $modelMetadata['incrementing'] ? 'integer' : (($modelMetadata['keyType'] ?? 'string') === 'int' ? 'integer' : 'string')];
        }

        if (is_array($column) && ($column['enum_values'] ?? []) !== []) {
            return $this->schemaFromColumnMetadata($column);
        }

        $cast = strtolower((string) ($modelMetadata['casts'][$modelField] ?? ''));

        if ($cast === '') {
            if (is_array($column)) {
                $schema = $this->schemaFromColumnMetadata($column);
                if ($schema !== null) {
                    return $schema;
                }
            }

            if (str_ends_with($lower, '_at')) {
                return ['type' => ['string', 'null'], 'format' => 'date-time'];
            }

            return null;
        }

        return match (true) {
            in_array($cast, ['bool', 'boolean'], true) => ['type' => 'boolean'],
            in_array($cast, ['int', 'integer'], true) => ['type' => ['integer', 'null']],
            in_array($cast, ['real', 'float', 'double', 'decimal'], true) => ['type' => ['number', 'null']],
            in_array($cast, ['array', 'json', 'collection'], true) && $this->isJsonObjectField($field) => ['type' => ['object', 'null'], 'additionalProperties' => true],
            in_array($cast, ['array', 'json', 'collection'], true) => ['type' => ['array', 'null'], 'items' => ['type' => 'object', 'additionalProperties' => false]],
            $cast === 'object' => ['type' => ['object', 'null'], 'additionalProperties' => true],
            $cast === 'date' || str_contains($cast, 'immutable_date') => ['type' => ['string', 'null'], 'format' => 'date'],
            str_contains($cast, 'datetime') || str_contains($cast, 'immutable_datetime') => ['type' => ['string', 'null'], 'format' => 'date-time'],
            default => ['type' => ['string', 'null']],
        };
    }

    /** @param array<string,mixed> $column
     *  @return array<string,mixed>|null
     */
    private function schemaFromColumnMetadata(array $column): ?array
    {
        $typeName = strtolower((string) ($column['type_name'] ?? ''));
        $nullable = (bool) ($column['nullable'] ?? false);
        $enumValues = array_values(array_map('strval', (array) ($column['enum_values'] ?? [])));

        $schema = match (true) {
            $enumValues !== [] => ['type' => 'string', 'enum' => $enumValues],
            in_array($typeName, ['int2', 'int4', 'int8', 'integer', 'bigint', 'smallint'], true) => ['type' => 'integer'],
            in_array($typeName, ['numeric', 'decimal', 'float4', 'float8', 'real', 'double'], true) => ['type' => 'number'],
            in_array($typeName, ['bool', 'boolean'], true) => ['type' => 'boolean'],
            in_array($typeName, ['json', 'jsonb', 'array', 'collection'], true) => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false]],
            $typeName === 'date' => ['type' => 'string', 'format' => 'date'],
            in_array($typeName, ['timestamp', 'timestamptz', 'datetime'], true) => ['type' => 'string', 'format' => 'date-time'],
            default => null,
        };

        if ($schema === null || ! $nullable) {
            return $schema;
        }

        $schema['type'] = [$schema['type'], 'null'];

        return $schema;
    }

    /** @return array<string,mixed> */
    private function schemaFromArrayLiteral(string $valueSource): array
    {
        if (str_contains($valueSource, '=>')) {
            return ['type' => 'object', 'additionalProperties' => false];
        }

        return ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false]];
    }

    private function looksLikeStringField(string $lower): bool
    {
        foreach (['name', 'code', 'title', 'label', 'description', 'jenis', 'status', 'email', 'username', 'feeder'] as $needle) {
            if (str_contains($lower, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function resolveModelClass(string $resourceClass): ?string
    {
        if (! class_exists($resourceClass)) {
            return null;
        }

        $resourceReflection = new ReflectionClass($resourceClass);
        $resourceNamespace = $resourceReflection->getNamespaceName();
        $resourceBase = class_basename($resourceClass);
        $modelBase = preg_replace('/Resource$/', '', $resourceBase) ?: $resourceBase;
        $eloquentNamespace = str_replace('\\Presentation\\Http\\Resources\\', '\\Infrastructure\\Eloquent\\', $resourceNamespace.'\\');
        $eloquentNamespace = rtrim($eloquentNamespace, '\\');

        foreach ([$modelBase, $modelBase.'s', preg_replace('/a$/', 'as', $modelBase) ?: $modelBase] as $candidate) {
            $fqcn = $eloquentNamespace.'\\'.$candidate;
            if (class_exists($fqcn) && is_subclass_of($fqcn, Model::class)) {
                return $fqcn;
            }
        }

        $resourceFile = $resourceReflection->getFileName();
        if (! is_string($resourceFile) || $resourceFile === '') {
            return null;
        }

        $eloquentDir = str_replace('/Presentation/Http/Resources/', '/Infrastructure/Eloquent/', dirname($resourceFile).'/');
        if (! is_dir($eloquentDir)) {
            return null;
        }

        $candidates = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($eloquentDir));
        foreach ($iterator as $fileInfo) {
            if (! $fileInfo->isFile() || $fileInfo->getExtension() !== 'php') {
                continue;
            }

            $basename = $fileInfo->getBasename('.php');
            $distance = levenshtein(strtolower($modelBase), strtolower($basename));
            $candidates[] = ['basename' => $basename, 'distance' => $distance];
        }

        usort($candidates, static fn (array $left, array $right): int => $left['distance'] <=> $right['distance']);

        foreach (array_slice($candidates, 0, 3) as $candidate) {
            $fqcn = $eloquentNamespace.'\\'.$candidate['basename'];
            if (class_exists($fqcn) && is_subclass_of($fqcn, Model::class)) {
                return $fqcn;
            }
        }

        return null;
    }

    /** @return array{casts:array<string,string>,keyType:?string,incrementing:bool,fillable:array<int,string>,appends:array<int,string>,column_map:array<string,array<string,mixed>>}|null */
    private function modelMetadata(?string $modelClass): ?array
    {
        $model = $this->instantiateModel($modelClass);
        if (! $model instanceof Model) {
            return null;
        }

        $casts = [];
        foreach ($model->getCasts() as $field => $cast) {
            $casts[(string) $field] = strtolower((string) $cast);
        }

        return [
            'casts' => $casts,
            'keyType' => method_exists($model, 'getKeyType') ? (string) $model->getKeyType() : null,
            'incrementing' => method_exists($model, 'getIncrementing') ? (bool) $model->getIncrementing() : false,
            'fillable' => array_values(array_map('strval', $model->getFillable())),
            'appends' => array_values(array_map('strval', $model->getAppends())),
            'column_map' => $this->modelColumnMap($model),
        ];
    }

    /** @return array<string,mixed>|null */
    private function schemaFromRelationMetadata(string $relationField, ?string $modelClass, array $visited = []): ?array
    {
        $relation = $this->resolveRelation($modelClass, $relationField);
        if (! $relation instanceof Relation) {
            return null;
        }

        $relatedModelClass = get_class($relation->getRelated());
        $relatedResourceClass = $this->resolveResourceClassFromModel($relatedModelClass);
        $relatedSchema = $relatedResourceClass !== null
            ? $this->schema($relatedResourceClass, $visited)
            : $this->schemaFromModelClass($relatedModelClass, $visited);

        if ($this->relationReturnsCollection($relation)) {
            return [
                'type' => 'array',
                'items' => $relatedSchema,
            ];
        }

        return [
            'anyOf' => [
                $relatedSchema,
                ['type' => 'null'],
            ],
        ];
    }

    /** @return array<string,mixed> */
    private function schemaFromModelClass(string $modelClass, array $visited = []): array
    {
        if (in_array($modelClass, $visited, true)) {
            return ['type' => 'object', 'additionalProperties' => false];
        }

        $metadata = $this->modelMetadata($modelClass);
        if ($metadata === null) {
            return ['type' => 'object', 'additionalProperties' => false];
        }

        $properties = [];
        foreach (array_values(array_unique([...$metadata['fillable'], ...$metadata['appends']])) as $field) {
            if ($this->isSensitive($field)) {
                continue;
            }

            $properties[$field] = $this->schemaFromModelMetadata($field, $field, $metadata)
                ?? $this->guessFieldSchema($field, '', $metadata, $modelClass, [...$visited, $modelClass]);
        }

        if ($properties === []) {
            $properties['id'] = ['type' => 'string'];
        }

        return [
            'type' => 'object',
            'properties' => $properties,
            'additionalProperties' => false,
            'x-source-model' => $modelClass,
        ];
    }

    private function instantiateModel(?string $modelClass): ?Model
    {
        if ($modelClass === null || ! class_exists($modelClass) || ! is_subclass_of($modelClass, Model::class)) {
            return null;
        }

        try {
            return new $modelClass();
        } catch (ReflectionException|Throwable) {
            return null;
        }
    }

    /** @return array<string, array<string,mixed>> */
    private function modelColumnMap(Model $model): array
    {
        $table = $model->getTable();
        if ($table === '') {
            return [];
        }

        if (array_key_exists($table, $this->columnMapCache)) {
            return $this->columnMapCache[$table];
        }

        try {
            $schema = $this->inspector->inspectTable($table);
        } catch (Throwable) {
            return $this->columnMapCache[$table] = [];
        }

        $columnMap = [];
        foreach ((array) ($schema['columns'] ?? []) as $column) {
            $name = (string) ($column['name'] ?? '');
            if ($name === '') {
                continue;
            }

            $columnMap[$name] = $column;
        }

        return $this->columnMapCache[$table] = $columnMap;
    }

    private function resolveRelation(?string $modelClass, string $relationField): ?Relation
    {
        $model = $this->instantiateModel($modelClass);
        if (! $model instanceof Model || ! method_exists($model, $relationField)) {
            return null;
        }

        try {
            $relation = $model->{$relationField}();
        } catch (Throwable) {
            return null;
        }

        return $relation instanceof Relation ? $relation : null;
    }

    private function relationReturnsCollection(Relation $relation): bool
    {
        return $relation instanceof HasMany
            || $relation instanceof BelongsToMany
            || $relation instanceof MorphMany
            || $relation instanceof MorphToMany;
    }

    private function resolveResourceClassFromModel(string $modelClass): ?string
    {
        if (! class_exists($modelClass) || ! is_subclass_of($modelClass, Model::class)) {
            return null;
        }

        $resourceClass = str_replace('\\Infrastructure\\Eloquent\\', '\\Presentation\\Http\\Resources\\', $modelClass).'Resource';
        if (class_exists($resourceClass)) {
            return $resourceClass;
        }

        $modelReflection = new ReflectionClass($modelClass);
        $modelFile = $modelReflection->getFileName();
        if (! is_string($modelFile) || $modelFile === '') {
            return null;
        }

        $resourceDir = str_replace('/Infrastructure/Eloquent/', '/Presentation/Http/Resources/', dirname($modelFile).'/');
        if (! is_dir($resourceDir)) {
            return null;
        }

        $resourceBasename = class_basename($modelClass).'Resource';
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($resourceDir));

        foreach ($iterator as $fileInfo) {
            if (! $fileInfo->isFile() || $fileInfo->getExtension() !== 'php') {
                continue;
            }

            if ($fileInfo->getBasename('.php') !== $resourceBasename) {
                continue;
            }

            $relativePath = str_replace([$resourceDir, '/', '.php'], ['', '\\', ''], $fileInfo->getPathname());
            $resourceNamespace = str_replace('\\Infrastructure\\Eloquent\\', '\\Presentation\\Http\\Resources\\', $modelReflection->getNamespaceName());
            $fqcn = trim($resourceNamespace.'\\'.$relativePath, '\\');

            if (class_exists($fqcn)) {
                return $fqcn;
            }
        }

        return null;
    }

    private function resolveClass(string $declaringController, string $shortOrFqcn): string
    {
        if (str_contains($shortOrFqcn, '\\') && class_exists($shortOrFqcn)) {
            return $shortOrFqcn;
        }

        $controllerNs = substr($declaringController, 0, strrpos($declaringController, '\\'));
        $candidate = str_replace('Controllers', 'Resources', $controllerNs) . '\\' . class_basename($shortOrFqcn);
        return class_exists($candidate) ? $candidate : $shortOrFqcn;
    }

    private function isSensitive(string $field): bool
    {
        $field = strtolower($field);
        foreach ((array) config('openapi-generator.sensitive_fields', []) as $sensitive) {
            if ($field === strtolower((string) $sensitive) || str_contains($field, strtolower((string) $sensitive))) {
                return true;
            }
        }
        return false;
    }

    private function isJsonObjectField(string $field): bool
    {
        return in_array(strtolower($field), ['settings', 'metadata', 'configuration'], true);
    }

    /** @param array<string,mixed> $schema @return array<string,mixed> */
    private function mergeSchemaOverride(string $resourceClass, array $schema): array
    {
        if (! method_exists($resourceClass, 'openApiSchema')) {
            return $schema;
        }

        try {
            $override = $resourceClass::openApiSchema();
        } catch (Throwable) {
            return $schema;
        }

        if (is_array($override) && ($override['x-openapi-replace-properties'] ?? false) === true) {
            $schema['properties'] = (array) ($override['properties'] ?? []);
            unset($override['x-openapi-replace-properties'], $override['properties']);
        }

        return is_array($override) ? $this->deepMerge($schema, $override) : $schema;
    }

    /** @param array<string,mixed> $base @param array<string,mixed> $override @return array<string,mixed> */
    private function deepMerge(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            if (is_array($value) && ! array_is_list($value) && isset($base[$key]) && is_array($base[$key]) && ! array_is_list($base[$key])) {
                $base[$key] = $this->deepMerge($base[$key], $value);
            } else {
                $base[$key] = $value;
            }
        }

        return $base;
    }
}
