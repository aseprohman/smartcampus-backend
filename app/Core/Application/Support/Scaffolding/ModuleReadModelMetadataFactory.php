<?php

namespace App\Core\Application\Support\Scaffolding;

use Illuminate\Support\Str;
use RuntimeException;

final readonly class ModuleReadModelMetadataFactory
{
    public function buildMetadata(array $schema, ReadModelScaffoldOptions $options): array
    {
        $module = Str::studly(trim($options->module));
        $table = $this->normalizeTableName((string) ($schema['table'] ?? $options->table));
        $routeSegments = $this->parseRouteSegments($options->route);
        $folderSegments = $this->parseFolderSegments($options->folder);
        $fileBase = $this->parseFileBase($options->file);
        $actionSegment = $routeSegments[array_key_last($routeSegments)];
        $groupSegments = count($routeSegments) > 1 ? array_slice($routeSegments, 0, -1) : [$actionSegment];
        $actionMethod = Str::camel(Str::studly($actionSegment));
        $actionBase = Str::studly($actionSegment);
        $modelClass = Str::studly($table);
        $folderPathSuffix = implode('/', $folderSegments);
        $folderNamespaceSuffix = implode('\\', $folderSegments);
        $modelNamespace = 'App\\Modules\\'.$module.'\\Infrastructure\\Eloquent\\'.$folderNamespaceSuffix;
        $routeFile = $folderPathSuffix.'/'.$fileBase.'.php';
        $controller = $fileBase.'Controller';
        $policy = implode('', $folderSegments).$fileBase.'Policy';
        $queryClass = 'Get'.$modelClass.'ReadModelQuery';
        $requestClass = $actionBase.'Request';
        $resourceClass = $modelClass.'Resource';
        $permissionSegments = array_merge(
            array_map(static fn (string $segment): string => str_replace('-', '_', $segment), $groupSegments),
            [str_replace('-', '_', $actionSegment)],
        );
        $columns = (array) ($schema['columns'] ?? []);
        $columnMap = [];
        $resourceColumns = [];
        $filterableColumns = [];
        $searchableColumns = [];
        $sortableColumns = [];
        $casts = [];

        foreach ($columns as $column) {
            $name = (string) ($column['name'] ?? '');
            $typeName = strtolower((string) ($column['type_name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $columnMap[$name] = $column;

            if ($this->isSensitiveColumn($name)) {
                continue;
            }

            $resourceColumns[] = $name;
            $filterableColumns[] = $name;

            if ($this->isSearchableColumn($column)) {
                $searchableColumns[] = $name;
            }

            if (! $this->shouldCastAsArray($typeName)) {
                $sortableColumns[] = $name;
            }

            if ($this->shouldCastAsBoolean($typeName)) {
                $casts[$name] = 'boolean';
            } elseif ($this->shouldCastAsArray($typeName)) {
                $casts[$name] = 'array';
            } elseif ($this->shouldCastAsDateOnly($typeName)) {
                $casts[$name] = 'date';
            } elseif ($this->shouldCastAsDateTime($typeName)) {
                $casts[$name] = 'datetime';
            } elseif ($this->shouldCastAsInteger($typeName)) {
                $casts[$name] = 'integer';
            } elseif ($this->shouldCastAsFloat($typeName)) {
                $casts[$name] = 'float';
            }
        }

        return [
            'module' => $module,
            'table' => $table,
            'route_segments' => $routeSegments,
            'group_segments' => $groupSegments,
            'group_route_prefix' => implode('/', $groupSegments),
            'group_route_name' => implode('.', $groupSegments),
            'action_segment' => $actionSegment,
            'action_base' => $actionBase,
            'action_method' => $actionMethod,
            'action_route_path' => count($routeSegments) > 1 ? $actionSegment : '/',
            'action_route_name' => count($routeSegments) > 1 ? $actionSegment : 'index',
            'folder_segments' => $folderSegments,
            'folder_path_suffix' => $folderPathSuffix,
            'folder_namespace_suffix' => $folderNamespaceSuffix,
            'file_base' => $fileBase,
            'route_file' => $routeFile,
            'controller' => $controller,
            'policy' => $policy,
            'model' => $modelClass,
            'model_fqcn' => $modelNamespace.'\\'.$modelClass,
            'query' => $queryClass,
            'request' => $requestClass,
            'resource' => $resourceClass,
            'permission_slug' => $this->moduleSlug($module).'.'.implode('.', $permissionSegments),
            'columns' => $columns,
            'column_map' => $columnMap,
            'resource_columns' => $resourceColumns,
            'filterable_columns' => $filterableColumns,
            'searchable_columns' => $searchableColumns,
            'sortable_columns' => $sortableColumns,
            'casts' => $casts,
            'has_timestamps' => array_key_exists('created_at', $columnMap) && array_key_exists('updated_at', $columnMap),
        ];
    }

    private function normalizeTableName(string $table): string
    {
        $table = trim($table);

        if (! str_contains($table, '.')) {
            return $table;
        }

        $segments = explode('.', $table);

        return (string) end($segments);
    }

    /**
     * @return array<int, string>
     */
    private function parseRouteSegments(string $route): array
    {
        $segments = array_values(array_filter(array_map(
            static fn (string $segment): string => Str::kebab(trim($segment)),
            preg_split('#/+?#', str_replace('\\', '/', trim($route))) ?: []
        )));

        if ($segments === []) {
            throw new RuntimeException('Route path tidak valid.');
        }

        return $segments;
    }

    /**
     * @return array<int, string>
     */
    private function parseFolderSegments(string $folder): array
    {
        $segments = array_values(array_filter(array_map(
            static fn (string $segment): string => Str::studly(Str::kebab(trim($segment))),
            preg_split('#/+?#', str_replace('\\', '/', trim($folder))) ?: []
        )));

        if ($segments === []) {
            throw new RuntimeException('Folder path tidak valid.');
        }

        return $segments;
    }

    private function parseFileBase(string $file): string
    {
        $file = trim($file);

        if ($file === '' || preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $file) !== 1) {
            throw new RuntimeException('Nama file readmodel tidak valid.');
        }

        return Str::studly($file);
    }

    private function moduleSlug(string $module): string
    {
        return strtoupper($module) === $module
            ? strtolower($module)
            : Str::snake($module);
    }

    private function isSensitiveColumn(string $name): bool
    {
        return preg_match('/(^password$|password_|_password$|secret|token|otp|credential|private_key|_hash$|_encrypted$)/i', $name) === 1;
    }

    private function isSearchableColumn(array $column): bool
    {
        return in_array(strtolower((string) ($column['type_name'] ?? '')), ['varchar', 'text', 'uuid'], true);
    }

    private function shouldCastAsBoolean(string $typeName): bool
    {
        return in_array($typeName, ['bool', 'boolean'], true);
    }

    private function shouldCastAsArray(string $typeName): bool
    {
        return in_array($typeName, ['json', 'jsonb', '_json', '_jsonb', 'array'], true);
    }

    private function shouldCastAsDateOnly(string $typeName): bool
    {
        return $typeName === 'date';
    }

    private function shouldCastAsDateTime(string $typeName): bool
    {
        return in_array($typeName, ['datetime', 'timestamp', 'timestamptz'], true);
    }

    private function shouldCastAsInteger(string $typeName): bool
    {
        return in_array($typeName, ['int2', 'int4', 'int8', 'integer', 'bigint', 'smallint'], true);
    }

    private function shouldCastAsFloat(string $typeName): bool
    {
        return in_array($typeName, ['float4', 'float8', 'numeric', 'decimal'], true);
    }
}
