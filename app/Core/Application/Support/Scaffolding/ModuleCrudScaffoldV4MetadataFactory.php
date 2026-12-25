<?php

namespace App\Core\Application\Support\Scaffolding;

use Illuminate\Support\Str;
use RuntimeException;

final readonly class ModuleCrudScaffoldV4MetadataFactory
{
    public const ROOT_FOLDER_SENTINEL = '__ROOT__';

    private const ROUTE_PARAMETER_MAX_LENGTH = 32;

    public function __construct(
        private SchemaInspectorInterface $inspector,
        private ?RelatedModelClassResolverV4 $relatedModelResolver = null,
    ) {}

    /**
     * @param array{table:string,columns:array<int,array<string,mixed>>,indexes:array<int,array<string,mixed>>,foreign_keys:array<int,array<string,mixed>>} $schema
     * @param array<string, array{table:string,model_fqcn:string,model_namespace:string,model_short_name:string}> $plannedModels
     * @return array<string, mixed>
     */
    public function buildEntityMetadata(string $module, array $schema, CrudScaffoldV3Options $options, array $plannedModels = []): array
    {
        $table = $schema['table'];
        $connection = $options->connection;
        $modelReference = $this->describeModelReference($module, $table, $options);
        $entity = $modelReference['entity'];
        $modelClass = $modelReference['model_class'];
        $logicBaseName = $modelReference['logic_base_name'];
        $entityVariable = Str::camel($entity);
        $entitySlug = Str::snake($entity);
        $routeSegments = $modelReference['route_segments'];
        $folderOverrideProvided = $modelReference['folder_override_provided'];
        $folderSegments = $modelReference['folder_segments'];
        $routeFileDirectory = implode('/', $folderSegments);
        $routeLeafFile = Str::studly($routeSegments[array_key_last($routeSegments)]).'.php';
        $routeFile = $routeFileDirectory === ''
            ? $routeLeafFile
            : ($folderOverrideProvided
                ? $routeFileDirectory.'/'.$routeLeafFile
                : $routeFileDirectory.'.php');
        $routeName = implode('.', $routeSegments);
        $routePrefix = implode('/', $routeSegments);
        $permissionSegments = array_map(
            static fn (string $segment): string => str_replace('-', '_', $segment),
            $routeSegments
        );
        $permissionSlug = implode('.', $permissionSegments);
        $controllerBase = Str::studly($routeSegments[array_key_last($routeSegments)]);
        $controller = $controllerBase.'Controller';
        $model = $modelClass;
        $resource = $modelClass.'Resource';
        $storeRequest = 'Store'.$entity.'Request';
        $updateRequest = 'Update'.$entity.'Request';
        $bulkRequest = 'BulkUpsert'.$entity.'Request';
        $indexRequest = 'Index'.$entity.'Request';
        $createAction = 'Create'.$logicBaseName.'Action';
        $updateAction = 'Update'.$logicBaseName.'Action';
        $deleteAction = 'Delete'.$logicBaseName.'Action';
        $bulkAction = 'BulkUpsert'.$logicBaseName.'Action';
        $indexQuery = 'Get'.$logicBaseName.'ListQuery';
        $detailQuery = 'Get'.$logicBaseName.'DetailQuery';
        $repositoryInterface = $logicBaseName.'RepositoryInterface';
        $repository = 'Eloquent'.$logicBaseName.'Repository';
        $policy = $logicBaseName.'Policy';
        $mutationService = $logicBaseName.'MutationService';
        $columns = $schema['columns'];
        $foreignKeys = $schema['foreign_keys'];
        $indexes = $schema['indexes'];
        $columnMap = [];

        foreach ($columns as $column) {
            $columnMap[(string) $column['name']] = $column;
        }

        $primaryKey = 'id';
        foreach ($indexes as $index) {
            if (($index['primary'] ?? false) === true && isset($index['columns'][0])) {
                $primaryKey = (string) $index['columns'][0];
                break;
            }
        }

        $primaryColumn = $columnMap[$primaryKey] ?? ['name' => $primaryKey, 'type_name' => 'varchar', 'nullable' => false, 'auto_increment' => false];
        $usesSoftDeletes = array_key_exists('deleted_at', $columnMap);
        $searchableColumns = [];
        $sortableColumns = [];
        $fillableColumns = [];
        $resourceColumns = [];
        $casts = [];
        $hidden = [];
        $belongsTo = [];
        $hasMany = [];
        $uniqueColumns = [];
        $unresolvedRelations = [];
        $fileUploadFields = [];

        foreach ($indexes as $index) {
            $indexColumns = array_values($index['columns'] ?? []);
            if (($index['unique'] ?? false) === true && count($indexColumns) === 1 && ($index['primary'] ?? false) !== true) {
                $uniqueColumns[] = (string) $indexColumns[0];
            }
        }

        foreach ($columns as $column) {
            $name = (string) $column['name'];
            $typeName = strtolower((string) ($column['type_name'] ?? ''));

            if ($this->isSensitiveColumn($name)) {
                $hidden[] = $name;
            }

            if ($this->shouldCastAsBoolean($typeName)) {
                $casts[$name] = 'boolean';
            } elseif ($this->shouldCastAsArray($typeName)) {
                $casts[$name] = 'array';
            } elseif ($this->shouldCastAsDateOnly($typeName)) {
                $casts[$name] = 'date';
            } elseif ($this->shouldCastAsDateTime($typeName)) {
                $casts[$name] = 'datetime';
            }

            if ($this->isSearchableColumn($column)) {
                $searchableColumns[] = $name;
            }

            if (! $this->isNonSortableColumn($column)) {
                $sortableColumns[] = $name;
            }

            if (! $this->isSystemManagedColumn($column)) {
                $fillableColumns[] = $name;
            }

            if (! $this->isSensitiveColumn($name)) {
                $resourceColumns[] = $name;
            }
        }

        foreach ($foreignKeys as $foreignKey) {
            $localColumn = (string) ($foreignKey['columns'][0] ?? '');
            $foreignTable = $this->normalizeForeignTable((string) ($foreignKey['foreign_table'] ?? ''));
            $foreignColumn = (string) ($foreignKey['foreign_columns'][0] ?? 'id');

            if ($localColumn === '') {
                continue;
            }

            try {
                $relatedModel = $this->resolveRelatedModelReference(
                    $foreignTable,
                    $table,
                    $localColumn,
                    $plannedModels,
                );
            } catch (MissingRelatedModelException $exception) {
                if (! $options->tolerateMissingRelatedModels) {
                    throw $exception;
                }

                $unresolvedRelations[] = [
                    'source_table' => $exception->sourceTable,
                    'relation_name' => $exception->relationName,
                    'foreign_table' => $exception->foreignTable,
                ];

                continue;
            }
            $relatedEntity = $relatedModel['model_short_name'];

            $relationMethod = $this->relationMethodName($localColumn, $relatedEntity);

            $belongsTo[] = [
                'method' => $relationMethod,
                'model' => $relatedEntity,
                'model_fqcn' => $relatedModel['model_fqcn'],
                'model_namespace' => $relatedModel['model_namespace'],
                'model_short_name' => $relatedModel['model_short_name'],
                'table' => $foreignTable,
                'foreign_key' => $localColumn,
                'owner_key' => $foreignColumn,
            ];

            if ($foreignTable === 'file') {
                $fileUploadFields[] = [
                    'column' => $localColumn,
                    'relation_method' => $relationMethod,
                    'upload_field' => $localColumn.'_file',
                    'upload_getter' => Str::camel($localColumn.'_file'),
                    'preview_field' => $localColumn.'_preview',
                    'nullable' => (bool) ($columnMap[$localColumn]['nullable'] ?? true),
                    'category_config_key' => 'shared.file_upload_categories.'.$table.'.'.$localColumn,
                ];
            }
        }

        foreach ($this->inspector->getTableListing($connection) as $listedTable) {
            $listedTable = $this->normalizeForeignTable($listedTable);

            if ($listedTable === $table || ! $this->inspector->hasTable($listedTable, $connection)) {
                continue;
            }

            $otherSchema = $this->inspector->inspectTable($listedTable, $connection);

            foreach ($otherSchema['foreign_keys'] as $foreignKey) {
                if ($this->normalizeForeignTable((string) ($foreignKey['foreign_table'] ?? '')) !== $table) {
                    continue;
                }

                $localColumn = (string) ($foreignKey['columns'][0] ?? '');
                if ($localColumn === '') {
                    continue;
                }

                try {
                    $relatedModel = $this->resolveRelatedModelReference(
                        $listedTable,
                        $table,
                        $localColumn,
                        $plannedModels,
                    );
                } catch (MissingRelatedModelException $exception) {
                    if (! $options->tolerateMissingRelatedModels) {
                        throw $exception;
                    }

                    $unresolvedRelations[] = [
                        'source_table' => $exception->sourceTable,
                        'relation_name' => $exception->relationName,
                        'foreign_table' => $exception->foreignTable,
                    ];

                    continue;
                }
                $hasMany[] = [
                    'method' => $this->tableRelationMethodName($listedTable),
                    'model' => $relatedModel['model_short_name'],
                    'model_fqcn' => $relatedModel['model_fqcn'],
                    'model_namespace' => $relatedModel['model_namespace'],
                    'model_short_name' => $relatedModel['model_short_name'],
                    'foreign_key' => $localColumn,
                    'table' => $listedTable,
                ];
            }
        }

        $belongsTo = $this->ensureUniqueRelationMethods($belongsTo);
        $hasMany = $this->ensureUniqueRelationMethods(
            $hasMany,
            array_map(static fn (array $relation): string => (string) ($relation['method'] ?? ''), $belongsTo),
        );

        $parentSelector = trim((string) ($options->parent ?? ''));
        $parentResource = $parentSelector !== ''
            ? $this->resolveParentResource($module, $table, $belongsTo, $options)
            : null;

        $routeLeaf = $routeSegments[array_key_last($routeSegments)];
        $parameterName = $this->routeParameterName(
            preferredBase: $entityVariable,
            compactBase: $routeLeaf,
            reservedNames: $parentResource !== null ? [$parentResource['parameter_name']] : [],
        );

        if ($parentResource !== null) {
            if (count($routeSegments) > 1) {
                $parentPathSegments = array_slice($routeSegments, 0, -1);
                $childLeaf = $routeSegments[array_key_last($routeSegments)];

                $routePrefix = implode('/', array_filter([
                    implode('/', $parentPathSegments),
                    '{'.$parentResource['parameter_name'].'}',
                    $childLeaf,
                ], static fn (?string $segment): bool => $segment !== null && $segment !== ''));
            } else {
                $routePrefix = $parentResource['route_base'].'/{'.$parentResource['parameter_name'].'}/'.$routeSegments[0];
                $routeName = $parentResource['route_base'].'.'.$routeName;
                $permissionSlug = $parentResource['route_base'].'.'.$permissionSlug;
            }
        }

        $enabledActions = $options->actions === []
            ? ['index', 'show', 'store', 'update', 'destroy']
            : array_values(array_unique($options->actions));
        $statusValues = array_values(array_unique($options->statuses));
        $supportsIndex = in_array('index', $enabledActions, true);
        $supportsShow = in_array('show', $enabledActions, true);
        $supportsStore = in_array('store', $enabledActions, true);
        $supportsUpdate = in_array('update', $enabledActions, true);
        $supportsDestroy = in_array('destroy', $enabledActions, true);
        $supportsStatus = $statusValues !== [];
        $supportsBulk = $options->bulkEnabled && ($supportsStore || $supportsUpdate);
        $needsDetailQuery = $supportsShow || $supportsUpdate || $supportsDestroy || $supportsStatus;
        $needsIndexQuery = $supportsIndex;
        $needsMutationService = $supportsStore || $supportsUpdate || $supportsBulk;
        $needsRepository = $needsIndexQuery;
        $needsWriteDto = $supportsStore || $supportsUpdate;
        $needsPolicyViewAny = $supportsIndex;
        $needsPolicyView = $supportsShow;
        $needsPolicyCreate = $supportsStore || $supportsBulk;
        $needsPolicyUpdate = $supportsUpdate || $supportsStatus;
        $needsPolicyDelete = $supportsDestroy;

        if ($statusValues !== [] && ! array_key_exists('status', $columnMap)) {
            throw new RuntimeException(sprintf(
                'Tabel [%s] tidak memiliki kolom [status], jadi action status tidak bisa dibuat.',
                $table
            ));
        }

        return [
            'module' => $module,
            'table' => $table,
            'entity' => $entity,
            'route_base_name' => $entity,
            'entity_variable' => $entityVariable,
            'entity_slug' => $entitySlug,
            'controller_base' => $controllerBase,
            'route_file' => $routeFile,
            'route_name' => $routeName,
            'route_prefix' => $routePrefix,
            'permission_slug' => $permissionSlug,
            'route_segments' => $routeSegments,
            'route_name_segments' => $routeSegments,
            'permission_segments' => $permissionSegments,
            'folder_segments' => $folderSegments,
            'folder_path_suffix' => $modelReference['folder_path_suffix'],
            'folder_namespace_suffix' => $modelReference['folder_namespace_suffix'],
            'route_file_directory' => $routeFileDirectory,
            'controller' => $controller,
            'model' => $model,
            'model_class' => $modelClass,
            'model_file' => $modelClass.'.php',
            'model_fqcn' => $modelReference['model_fqcn'],
            'logic_base_name' => $logicBaseName,
            'resource' => $resource,
            'store_request' => $storeRequest,
            'update_request' => $updateRequest,
            'bulk_request' => $bulkRequest,
            'index_request' => $indexRequest,
            'create_action' => $createAction,
            'update_action' => $updateAction,
            'delete_action' => $deleteAction,
            'bulk_action' => $bulkAction,
            'index_query' => $indexQuery,
            'detail_query' => $detailQuery,
            'status_action' => 'Update'.$logicBaseName.'StatusAction',
            'repository_interface' => $repositoryInterface,
            'repository' => $repository,
            'policy' => $policy,
            'mutation_service' => $mutationService,
            'parameter_name' => $parameterName,
            'columns' => $columns,
            'indexes' => $indexes,
            'foreign_keys' => $foreignKeys,
            'column_map' => $columnMap,
            'primary_key' => $primaryKey,
            'primary_column' => $primaryColumn,
            'uses_soft_deletes' => $usesSoftDeletes,
            'searchable_columns' => $searchableColumns,
            'sortable_columns' => $sortableColumns,
            'fillable_columns' => $fillableColumns,
            'resource_columns' => $resourceColumns,
            'casts' => $casts,
            'hidden' => array_values(array_unique($hidden)),
            'belongs_to' => $belongsTo,
            'has_many' => $hasMany,
            'file_upload_fields' => $fileUploadFields,
            'unresolved_relations' => $unresolvedRelations,
            'parent_resource' => $parentResource,
            'unique_columns' => array_values(array_unique($uniqueColumns)),
            'bulk_enabled' => $options->bulkEnabled,
            'enabled_actions' => $enabledActions,
            'status_values' => $statusValues,
            'supports_index' => $supportsIndex,
            'supports_show' => $supportsShow,
            'supports_store' => $supportsStore,
            'supports_update' => $supportsUpdate,
            'supports_destroy' => $supportsDestroy,
            'supports_status' => $supportsStatus,
            'supports_bulk' => $supportsBulk,
            'needs_detail_query' => $needsDetailQuery,
            'needs_index_query' => $needsIndexQuery,
            'needs_mutation_service' => $needsMutationService,
            'needs_repository' => $needsRepository,
            'needs_write_dto' => $needsWriteDto,
            'needs_policy_view_any' => $needsPolicyViewAny,
            'needs_policy_view' => $needsPolicyView,
            'needs_policy_create' => $needsPolicyCreate,
            'needs_policy_update' => $needsPolicyUpdate,
            'needs_policy_delete' => $needsPolicyDelete,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildResetMetadata(string $module, string $table, CrudScaffoldV3Options $options): array
    {
        $modelReference = $this->describeModelReference($module, $table, $options);
        $entity = $modelReference['entity'];
        $modelClass = $modelReference['model_class'];
        $logicBaseName = $modelReference['logic_base_name'];
        $routeSegments = $modelReference['route_segments'];
        $folderSegments = $modelReference['folder_segments'];
        $routeFileDirectory = implode('/', $folderSegments);
        $folderOverrideProvided = $modelReference['folder_override_provided'];
        $routeFile = $folderOverrideProvided
            ? (($routeFileDirectory !== '' ? $routeFileDirectory.'/' : '').Str::studly($routeSegments[array_key_last($routeSegments)]).'.php')
            : implode('/', $folderSegments).'.php';
        $permissionSegments = array_map(
            static fn (string $segment): string => str_replace('-', '_', $segment),
            $routeSegments
        );

        return [
            'module' => $module,
            'table' => $modelReference['table'],
            'entity' => $entity,
            'route_base_name' => $entity,
            'model' => $modelClass,
            'model_class' => $modelClass,
            'model_file' => $modelClass.'.php',
            'model_fqcn' => $modelReference['model_fqcn'],
            'logic_base_name' => $logicBaseName,
            'resource' => $entity.'Resource',
            'controller' => Str::studly($routeSegments[array_key_last($routeSegments)]).'Controller',
            'policy' => $logicBaseName.'Policy',
            'repository_interface' => $logicBaseName.'RepositoryInterface',
            'repository' => 'Eloquent'.$logicBaseName.'Repository',
            'mutation_service' => $logicBaseName.'MutationService',
            'index_query' => 'Get'.$logicBaseName.'ListQuery',
            'detail_query' => 'Get'.$logicBaseName.'DetailQuery',
            'store_request' => 'Store'.$entity.'Request',
            'update_request' => 'Update'.$entity.'Request',
            'bulk_request' => 'BulkUpsert'.$entity.'Request',
            'index_request' => 'Index'.$entity.'Request',
            'create_action' => 'Create'.$logicBaseName.'Action',
            'update_action' => 'Update'.$logicBaseName.'Action',
            'delete_action' => 'Delete'.$logicBaseName.'Action',
            'status_action' => 'Update'.$logicBaseName.'StatusAction',
            'bulk_action' => 'BulkUpsert'.$logicBaseName.'Action',
            'route_file' => $routeFile,
            'permission_slug' => implode('.', $permissionSegments),
            'folder_segments' => $folderSegments,
            'folder_path_suffix' => $modelReference['folder_path_suffix'],
            'folder_namespace_suffix' => $modelReference['folder_namespace_suffix'],
        ];
    }

    /**
     * @return array{
     *     table:string,
     *     entity:string,
     *     model_class:string,
     *     logic_base_name:string,
     *     route_segments:array<int, string>,
     *     folder_segments:array<int, string>,
     *     folder_path_suffix:string,
     *     folder_namespace_suffix:string,
     *     folder_override_provided:bool,
     *     model_fqcn:string,
     *     model_namespace:string,
     *     model_short_name:string
     * }
     */
    public function describeModelReference(string $module, string $table, CrudScaffoldV3Options $options): array
    {
        $table = $this->normalizeForeignTable($table);
        $modulePrefix = $this->moduleTablePrefix($module);
        $entityBase = Str::startsWith($table, $modulePrefix)
            ? Str::after($table, $modulePrefix)
            : $table;
        $routeSegments = $this->resolveRouteSegments($entityBase, $options->route);
        $folderSegments = $this->resolveFolderSegments($routeSegments, $options->folder);
        $entity = Str::studly($this->singularizeIdentifier($entityBase));
        $modelClass = Str::studly($table);
        $folderNamespaceSuffix = implode('\\', $folderSegments);
        $modelNamespace = 'App\\Modules\\'.$module.'\\Infrastructure\\Eloquent'
            .($folderNamespaceSuffix !== '' ? '\\'.$folderNamespaceSuffix : '');

        return [
            'table' => $table,
            'entity' => $entity,
            'model_class' => $modelClass,
            'logic_base_name' => $modelClass,
            'route_segments' => $routeSegments,
            'folder_segments' => $folderSegments,
            'folder_path_suffix' => implode('/', $folderSegments),
            'folder_namespace_suffix' => $folderNamespaceSuffix,
            'folder_override_provided' => trim((string) ($options->folder ?? '')) !== '',
            'model_fqcn' => $modelNamespace.'\\'.$modelClass,
            'model_namespace' => $modelNamespace,
            'model_short_name' => $modelClass,
        ];
    }

    private function normalizeForeignTable(string $table): string
    {
        return str_contains($table, '.')
            ? (string) Str::afterLast($table, '.')
            : $table;
    }

    private function moduleSlug(string $module): string
    {
        return strtoupper($module) === $module
            ? strtolower($module)
            : Str::snake($module);
    }

    private function moduleTablePrefix(string $module): string
    {
        return $this->moduleSlug($module).'_';
    }

    private function entityFromTable(string $module, string $table): string
    {
        $table = $this->normalizeForeignTable($table);
        $prefix = $this->moduleTablePrefix($module);
        $entityBase = Str::startsWith($table, $prefix)
            ? Str::after($table, $prefix)
            : $table;

        return Str::studly($this->singularizeIdentifier($entityBase));
    }

    /**
     * @param array<string, array{table:string,model_fqcn:string,model_namespace:string,model_short_name:string}> $plannedModels
     * @return array{table:string,model_fqcn:string,model_namespace:string,model_short_name:string}
     */
    private function resolveRelatedModelReference(
        string $foreignTable,
        string $sourceTable,
        string $relationName,
        array $plannedModels,
    ): array {
        if ($foreignTable === 'file') {
            return [
                'table' => 'file',
                'model_fqcn' => 'App\\Modules\\Shared\\Infrastructure\\Eloquent\\Documents\\File',
                'model_namespace' => 'App\\Modules\\Shared\\Infrastructure\\Eloquent\\Documents',
                'model_short_name' => 'File',
            ];
        }

        $resolver = $this->relatedModelResolver;

        if ($resolver === null) {
            throw new RuntimeException('Related model class resolver belum dikonfigurasi.');
        }

        return $resolver->resolve($foreignTable, $sourceTable, $relationName, $plannedModels);
    }

    private function routeBaseFromEntityBase(string $entityBase): string
    {
        $routeBase = Str::startsWith($entityBase, 'm_')
            ? Str::after($entityBase, 'm_')
            : $entityBase;

        return Str::kebab($this->singularizeIdentifier($routeBase));
    }

    /**
     * @return array<int, string>
     */
    private function resolveRouteSegments(string $entityBase, ?string $routeOverride): array
    {
        $routeOverride = trim((string) $routeOverride);

        if ($routeOverride === '') {
            return [$this->routeBaseFromEntityBase($entityBase)];
        }

        $segments = array_values(array_filter(array_map(
            static fn (string $segment): string => Str::kebab(trim($segment)),
            preg_split('#/+?#', str_replace('\\', '/', $routeOverride)) ?: []
        )));

        if ($segments === []) {
            throw new RuntimeException('Route path tidak valid.');
        }

        return $segments;
    }

    /**
     * @param array<int, string> $routeSegments
     * @return array<int, string>
     */
    private function resolveFolderSegments(array $routeSegments, ?string $folderOverride): array
    {
        $folderOverride = trim((string) $folderOverride);

        if ($folderOverride === self::ROOT_FOLDER_SENTINEL) {
            return [];
        }

        if ($folderOverride === '') {
            return [];
        }

        $segments = array_values(array_filter(array_map(
            static fn (string $segment): string => Str::studly(Str::kebab(trim($segment))),
            preg_split('#/+?#', str_replace('\\', '/', $folderOverride)) ?: []
        )));

        if ($segments === []) {
            throw new RuntimeException('Folder path tidak valid.');
        }

        return $segments;
    }

    private function relationMethodName(string $column, string $relatedEntity): string
    {
        if (Str::startsWith($column, 'id_')) {
            $column = Str::after($column, 'id_');
        }

        $method = Str::camel(Str::studly($column));

        if ($method === 'id') {
            $method = Str::camel($relatedEntity);
        }

        return $method;
    }

    private function tableRelationMethodName(string $table): string
    {
        return Str::camel(Str::studly($this->normalizeForeignTable($table)));
    }

    /**
     * @param array<int, array<string, mixed>> $relations
     * @param array<int, string> $reservedMethods
     * @return array<int, array<string, mixed>>
     */
    private function ensureUniqueRelationMethods(array $relations, array $reservedMethods = []): array
    {
        $normalized = [];
        $usedMethods = [];
        $seenSignatures = [];

        foreach ($reservedMethods as $method) {
            $method = trim((string) $method);

            if ($method !== '') {
                $usedMethods[$method] = true;
            }
        }

        foreach ($relations as $relation) {
            $signature = $this->relationSignature($relation);

            if (isset($seenSignatures[$signature])) {
                continue;
            }

            $method = trim((string) ($relation['method'] ?? ''));

            if ($method === '') {
                continue;
            }

            if (isset($usedMethods[$method])) {
                $method = $this->disambiguateRelationMethod($method, $relation, $usedMethods);
            }

            $relation['method'] = $method;
            $normalized[] = $relation;
            $usedMethods[$method] = true;
            $seenSignatures[$signature] = true;
        }

        return $normalized;
    }

    /**
     * @param array<string, mixed> $relation
     * @param array<string, bool> $usedMethods
     */
    private function disambiguateRelationMethod(string $baseMethod, array $relation, array $usedMethods): string
    {
        $suffixSource = (string) ($relation['foreign_key'] ?? $relation['table'] ?? $relation['model_short_name'] ?? 'relation');
        $suffixSource = Str::startsWith($suffixSource, 'id_')
            ? Str::after($suffixSource, 'id_')
            : $suffixSource;

        $candidates = [
            $baseMethod.'By'.Str::studly($suffixSource),
            $baseMethod.'From'.Str::studly((string) ($relation['table'] ?? 'relation')),
        ];

        foreach ($candidates as $candidate) {
            if (! isset($usedMethods[$candidate])) {
                return $candidate;
            }
        }

        $counter = 2;

        do {
            $candidate = $baseMethod.$counter;
            $counter++;
        } while (isset($usedMethods[$candidate]));

        return $candidate;
    }

    /**
     * @param array<string, mixed> $relation
     */
    private function relationSignature(array $relation): string
    {
        return implode('|', [
            (string) ($relation['table'] ?? ''),
            (string) ($relation['foreign_key'] ?? ''),
            (string) ($relation['owner_key'] ?? ''),
            (string) ($relation['model_fqcn'] ?? ''),
        ]);
    }

    /**
     * @param array<int, array<string, string>> $belongsTo
     * @return array<string, mixed>|null
     */
    private function resolveParentResource(string $module, string $table, array $belongsTo, CrudScaffoldV3Options $options): ?array
    {
        $selectedRelation = null;
        $selector = $options->parent !== null ? strtolower(trim($options->parent)) : null;

        if ($selector !== null && $selector !== '') {
            foreach ($belongsTo as $relation) {
                $matches = [
                    strtolower((string) $relation['table']),
                    strtolower((string) $relation['foreign_key']),
                    strtolower((string) $relation['model']),
                    strtolower($this->routeBaseFromEntityBase((string) $relation['table'])),
                ];

                if (in_array($selector, $matches, true)) {
                    $selectedRelation = $relation;
                    break;
                }
            }

            if ($selectedRelation === null) {
                throw new RuntimeException(sprintf(
                    'Parent selector [%s] tidak cocok dengan foreign key parent tabel [%s].',
                    $options->parent,
                    $table
                ));
            }
        } elseif (count($belongsTo) === 1) {
            $selectedRelation = $belongsTo[0];
        } elseif (count($belongsTo) === 0) {
            throw new RuntimeException(sprintf(
                'Tabel [%s] tidak memiliki foreign key parent yang bisa dipakai untuk mode subresource.',
                $table
            ));
        } else {
            throw new RuntimeException(sprintf(
                'Tabel [%s] memiliki lebih dari satu parent relation. Gunakan --parent untuk memilih parent.',
                $table
            ));
        }

        $parentTable = (string) $selectedRelation['table'];
        $parentSchema = $this->inspector->inspectTable($parentTable, $options->connection);
        $parentPrimaryKey = 'id';

        foreach ($parentSchema['indexes'] as $index) {
            if (($index['primary'] ?? false) === true && isset($index['columns'][0])) {
                $parentPrimaryKey = (string) $index['columns'][0];
                break;
            }
        }

        $parentColumnMap = [];
        foreach ($parentSchema['columns'] as $column) {
            $parentColumnMap[(string) $column['name']] = $column;
        }

        $parentEntity = $this->entityFromTable($module, $parentTable);

        return [
            'table' => $parentTable,
            'entity' => $parentEntity,
            'route_base' => $this->routeBaseFromEntityBase(Str::snake($parentEntity)),
            'parameter_name' => $this->routeParameterName(
                preferredBase: Str::camel($parentEntity),
                compactBase: $this->routeBaseFromEntityBase(Str::snake($parentEntity)),
            ),
            'foreign_key' => (string) $selectedRelation['foreign_key'],
            'owner_key' => (string) $selectedRelation['owner_key'],
            'primary_key' => $parentPrimaryKey,
            'primary_column' => $parentColumnMap[$parentPrimaryKey] ?? ['name' => $parentPrimaryKey, 'type_name' => 'varchar'],
        ];
    }

    /**
     * Symfony Routing limits route variable names to 32 characters.
     *
     * @param array<int, string> $reservedNames
     */
    private function routeParameterName(string $preferredBase, string $compactBase, array $reservedNames = []): string
    {
        $preferred = Str::camel($preferredBase).'Id';
        $compact = Str::camel(Str::studly($this->singularizeIdentifier($compactBase))).'Id';

        foreach (array_values(array_unique([$preferred, $compact])) as $candidate) {
            if ($this->isUsableRouteParameterName($candidate, $reservedNames)) {
                return $candidate;
            }
        }

        $base = Str::camel(Str::studly($this->singularizeIdentifier($compactBase)));
        if ($base === '' || preg_match('/^[A-Za-z_]/', $base) !== 1) {
            $base = 'resource';
        }

        $counter = 0;
        do {
            $hashSource = implode('|', [$preferred, $compact, ...$reservedNames, (string) $counter]);
            $suffix = substr(hash('sha256', $hashSource), 0, 8).'Id';
            $candidate = substr($base, 0, self::ROUTE_PARAMETER_MAX_LENGTH - strlen($suffix)).$suffix;
            $counter++;
        } while (! $this->isUsableRouteParameterName($candidate, $reservedNames));

        return $candidate;
    }

    /**
     * @param array<int, string> $reservedNames
     */
    private function isUsableRouteParameterName(string $candidate, array $reservedNames): bool
    {
        return strlen($candidate) <= self::ROUTE_PARAMETER_MAX_LENGTH
            && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $candidate) === 1
            && ! in_array($candidate, $reservedNames, true);
    }

    private function singularizeIdentifier(string $value): string
    {
        $normalized = str_replace('-', '_', trim($value));

        if ($normalized === '') {
            return $value;
        }

        $segments = explode('_', $normalized);
        $lastIndex = array_key_last($segments);

        if ($lastIndex === null) {
            return $normalized;
        }

        $segments[$lastIndex] = $this->singularizeSegment($segments[$lastIndex]);

        return implode('_', $segments);
    }

    private function singularizeSegment(string $segment): string
    {
        $segment = trim($segment);

        if (! $this->shouldSingularizeSegment($segment)) {
            return $segment;
        }

        return Str::singular($segment);
    }

    private function shouldSingularizeSegment(string $segment): bool
    {
        $segment = strtolower(trim($segment));

        if ($segment === '' || ! Str::endsWith($segment, 's')) {
            return false;
        }

        if (preg_match('/(ss|us)$/', $segment) === 1) {
            return false;
        }

        return preg_match('/(ies|ses|xes|zes|ches|shes|[a-z0-9]+s)$/', $segment) === 1;
    }

    /**
     * @param array<string, mixed> $column
     */
    private function isSearchableColumn(array $column): bool
    {
        $typeName = strtolower((string) ($column['type_name'] ?? ''));

        return in_array($typeName, ['varchar', 'text', 'uuid'], true)
            && ! $this->isSensitiveColumn((string) $column['name']);
    }

    /**
     * @param array<string, mixed> $column
     */
    private function isNonSortableColumn(array $column): bool
    {
        return $this->shouldCastAsArray(strtolower((string) ($column['type_name'] ?? '')));
    }

    /**
     * @param array<string, mixed> $column
     */
    private function isSystemManagedColumn(array $column): bool
    {
        $name = (string) $column['name'];

        if (($column['auto_increment'] ?? false) === true) {
            return true;
        }

        return in_array($name, [
            'id',
            'created_at',
            'updated_at',
            'deleted_at',
            'created_by',
            'updated_by',
            'deleted_by',
            'is_system',
        ], true);
    }

    private function isSensitiveColumn(string $name): bool
    {
        return preg_match('/(^password$|password_|_password$|secret|token|otp|credential|private_key|_hash$|_encrypted$)/i', $name) === 1;
    }

    private function shouldCastAsBoolean(string $typeName): bool
    {
        return in_array($typeName, ['bool', 'boolean'], true);
    }

    private function shouldCastAsArray(string $typeName): bool
    {
        return in_array($typeName, ['json', 'jsonb'], true);
    }

    private function shouldCastAsDateOnly(string $typeName): bool
    {
        return $typeName === 'date';
    }

    private function shouldCastAsDateTime(string $typeName): bool
    {
        return in_array($typeName, ['timestamp', 'timestamptz', 'datetime'], true);
    }
}
