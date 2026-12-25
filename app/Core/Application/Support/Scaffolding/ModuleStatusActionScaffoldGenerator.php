<?php

namespace App\Core\Application\Support\Scaffolding;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use RuntimeException;

final class ModuleStatusActionScaffoldGenerator
{
    public function __construct(
        private readonly SchemaInspectorInterface $inspector,
        private readonly Filesystem $files,
        private readonly ?ModuleCrudScaffoldV4MetadataFactory $metadataFactory = null,
        private readonly ?StatusActionDefinitionFactory $definitionFactory = null,
        private readonly ?string $basePath = null,
    ) {}

    public function generate(StatusActionScaffoldOptions $options): CrudScaffoldResult
    {
        $result = new CrudScaffoldResult();
        $module = Str::studly(trim($options->module));
        $table = trim($options->table);

        if ($module === '') {
            throw new RuntimeException('Module name is required.');
        }

        if (! $this->files->isDirectory($this->modulePath($module))) {
            throw new RuntimeException(sprintf('Module [%s] tidak ditemukan.', $module));
        }

        if ($table === '') {
            throw new RuntimeException('Option --table wajib diisi.');
        }

        if ($options->statuses === []) {
            throw new RuntimeException('Option --status wajib diisi minimal satu status.');
        }

        if (! $this->inspector->hasTable($table, $options->connection)) {
            throw new RuntimeException(sprintf('Tabel [%s] tidak ditemukan di schema fisik database aktif.', $this->normalizeTableName($table)));
        }

        $scaffoldOptions = new CrudScaffoldV3Options(
            module: $module,
            tables: [$table],
            parent: $options->parent,
            route: $options->route,
            folder: $options->folder,
            statuses: $options->statuses,
            force: $options->force,
            dryRun: $options->dryRun,
            connection: $options->connection,
            tolerateMissingRelatedModels: true,
            allowNonInteractiveMissingDependencies: true,
        );

        $schema = $this->inspector->inspectTable($table, $options->connection);
        $metadata = $this->metadataFactory()->buildEntityMetadata($module, $schema, $scaffoldOptions);
        $paths = $this->artifactPaths($module, $metadata);

        foreach (['model', 'resource', 'controller', 'detail_query', 'route', 'policy'] as $artifact) {
            if (! $this->files->exists($paths[$artifact])) {
                throw new RuntimeException(sprintf(
                    'Artefak scaffold [%s] tidak ditemukan: %s.',
                    $artifact,
                    $this->relativePath($paths[$artifact]),
                ));
            }
        }

        $definitions = $this->definitions()->make($options->statuses);

        if (! $options->dryRun) {
            $this->applyChanges(
                $module,
                $metadata,
                $paths,
                $definitions,
                new StatusActionScaffoldOptions(
                    module: $options->module,
                    table: $options->table,
                    statuses: $options->statuses,
                    route: $options->route,
                    folder: $options->folder,
                    parent: $options->parent,
                    connection: $options->connection,
                    force: $options->force,
                    dryRun: true,
                ),
                new CrudScaffoldResult(),
            );
        }

        $this->applyChanges($module, $metadata, $paths, $definitions, $options, $result);

        return $result;
    }

    /**
     * @param array<string, mixed> $metadata
     * @param array<string, string> $paths
     * @param array<int, array{value:string,method:string,label:string,ability:string}> $definitions
     */
    private function applyChanges(
        string $module,
        array $metadata,
        array $paths,
        array $definitions,
        StatusActionScaffoldOptions $options,
        CrudScaffoldResult $result,
    ): void {
        $this->upsertStatusAction($module, $metadata, $paths['action'], $definitions, $options, $result);
        $this->patchController($module, $metadata, $paths['controller'], $definitions, $options, $result);
        $this->patchRoutes($module, $metadata, $paths['route'], $definitions, $options, $result);
        $this->patchPolicy($metadata, $paths['policy'], $definitions, $options, $result);
    }

    /**
     * @param array<string, mixed> $metadata
     * @param array<int, array{value:string,method:string,label:string,ability:string}> $definitions
     */
    private function upsertStatusAction(
        string $module,
        array $metadata,
        string $path,
        array $definitions,
        StatusActionScaffoldOptions $options,
        CrudScaffoldResult $result,
    ): void {
        if (! $this->files->exists($path)) {
            $this->writeFile($path, $this->renderStatusAction($module, $metadata, $definitions), $options, $result);

            return;
        }

        $contents = $this->files->get($path);
        $pattern = '/private const ALLOWED_STATUSES\s*=\s*\[(?<body>.*?)\n\s*\];/s';

        if (preg_match($pattern, $contents, $match) !== 1) {
            throw new RuntimeException(sprintf('Konstanta ALLOWED_STATUSES tidak ditemukan pada [%s].', $this->relativePath($path)));
        }

        preg_match_all("/'([^']+)'/", (string) ($match['body'] ?? ''), $statusMatches);
        $statuses = array_values(array_unique([
            ...($statusMatches[1] ?? []),
            ...array_column($definitions, 'value'),
        ]));
        $lines = array_map(static fn (string $status): string => "        '{$status}',", $statuses);
        $replacement = "private const ALLOWED_STATUSES = [\n".implode("\n", $lines)."\n    ];";
        $updated = preg_replace($pattern, $replacement, $contents, 1);

        if (! is_string($updated)) {
            throw new RuntimeException(sprintf('Gagal memperbarui status action [%s].', $this->relativePath($path)));
        }

        $this->replaceFile($path, $updated, $options, $result);
    }

    /**
     * @param array<string, mixed> $metadata
     * @param array<int, array{value:string,method:string,label:string,ability:string}> $definitions
     */
    private function patchController(
        string $module,
        array $metadata,
        string $path,
        array $definitions,
        StatusActionScaffoldOptions $options,
        CrudScaffoldResult $result,
    ): void {
        $contents = $this->files->get($path);
        $imports = [
            $this->nestedClassImport($module, 'Application\\Actions', $metadata, $metadata['status_action']),
            $this->nestedClassImport($module, 'Application\\Queries', $metadata, $metadata['detail_query']),
            $this->nestedClassImport($module, 'Infrastructure\\Eloquent', $metadata, $metadata['model']),
            $this->nestedClassImport($module, 'Presentation\\Http\\Resources', $metadata, $metadata['resource']),
            'Illuminate\\Http\\JsonResponse',
            'Illuminate\\Http\\Request',
            'Illuminate\\Support\\Facades\\Gate',
        ];

        foreach ($imports as $import) {
            $contents = $this->ensureUseImport($contents, $import, $path);
        }

        foreach ($definitions as $definition) {
            $block = $this->renderControllerStatusBlock($metadata, $definition);
            $contents = $this->upsertBlock(
                contents: $contents,
                path: $path,
                kind: 'controller',
                status: $definition['value'],
                block: $block,
                force: $options->force,
                compatible: fn (string $value): bool => str_contains($value, "public function {$definition['method']}(")
                    && str_contains($value, "Gate::authorize('{$definition['ability']}'")
                    && str_contains($value, "'{$definition['value']}'"),
                collision: fn (string $value): bool => str_contains($value, "public function {$definition['method']}("),
                inserter: fn (string $value, string $generated): string => $this->insertBeforeLastClassBrace($value, $generated, $path),
            );
        }

        $this->replaceFile($path, $contents, $options, $result);
    }

    /**
     * @param array<string, mixed> $metadata
     * @param array<int, array{value:string,method:string,label:string,ability:string}> $definitions
     */
    private function patchRoutes(
        string $module,
        array $metadata,
        string $path,
        array $definitions,
        StatusActionScaffoldOptions $options,
        CrudScaffoldResult $result,
    ): void {
        $contents = $this->files->get($path);
        $permissionPrefix = $this->permissionPrefix($module, $metadata);

        foreach ($definitions as $definition) {
            $block = $this->renderRouteStatusBlock($module, $metadata, $definition);
            $contents = $this->upsertBlock(
                contents: $contents,
                path: $path,
                kind: 'route',
                status: $definition['value'],
                block: $block,
                force: $options->force,
                compatible: fn (string $value): bool => str_contains($value, "Route::post('{{$metadata['parameter_name']}}/{$definition['value']}', '{$definition['method']}')")
                    && str_contains($value, "->name('{$definition['method']}')")
                    && str_contains($value, "permission:{$permissionPrefix}.{$definition['method']}"),
                collision: fn (string $value): bool => str_contains($value, "->name('{$definition['method']}')")
                    || str_contains($value, "{{$metadata['parameter_name']}}/{$definition['value']}"),
                inserter: fn (string $value, string $generated): string => $this->insertBeforeRouteGroupEnd($value, $generated, $path),
            );
        }

        $this->replaceFile($path, $contents, $options, $result);
    }

    /**
     * @param array<string, mixed> $metadata
     * @param array<int, array{value:string,method:string,label:string,ability:string}> $definitions
     */
    private function patchPolicy(
        array $metadata,
        string $path,
        array $definitions,
        StatusActionScaffoldOptions $options,
        CrudScaffoldResult $result,
    ): void {
        $contents = $this->files->get($path);

        if (! str_contains($contents, 'private function canMutateModel(')) {
            throw new RuntimeException(sprintf('Helper canMutateModel tidak ditemukan pada policy [%s].', $this->relativePath($path)));
        }

        foreach ($definitions as $definition) {
            $block = $this->renderPolicyStatusBlock($metadata, $definition);
            $contents = $this->upsertBlock(
                contents: $contents,
                path: $path,
                kind: 'policy',
                status: $definition['value'],
                block: $block,
                force: $options->force,
                compatible: fn (string $value): bool => str_contains($value, "public function {$definition['ability']}(")
                    && str_contains($value, 'return $this->canMutateModel($actor, $model);'),
                collision: fn (string $value): bool => str_contains($value, "public function {$definition['ability']}("),
                inserter: fn (string $value, string $generated): string => $this->insertBeforePolicyHelpers($value, $generated, $path),
            );
        }

        $this->replaceFile($path, $contents, $options, $result);
    }

    /**
     * @param callable(string):bool $compatible
     * @param callable(string):bool $collision
     * @param callable(string,string):string $inserter
     */
    private function upsertBlock(
        string $contents,
        string $path,
        string $kind,
        string $status,
        string $block,
        bool $force,
        callable $compatible,
        callable $collision,
        callable $inserter,
    ): string {
        $start = "// <scaffold-action:{$kind} status={$status}>";
        $end = "// </scaffold-action:{$kind} status={$status}>";
        $pattern = '/^[ \t]*'.preg_quote($start, '/').'.*?^[ \t]*'.preg_quote($end, '/').'\R?/ms';

        if (preg_match($pattern, $contents) === 1) {
            if (! $force) {
                return $contents;
            }

            $updated = preg_replace($pattern, $block."\n", $contents, 1);

            if (! is_string($updated)) {
                throw new RuntimeException(sprintf('Gagal mengganti block status [%s] pada [%s].', $status, $this->relativePath($path)));
            }

            return $updated;
        }

        if ($compatible($contents)) {
            return $contents;
        }

        if ($collision($contents)) {
            throw new RuntimeException(sprintf(
                'Status [%s] berkonflik dengan code manual pada [%s].',
                $status,
                $this->relativePath($path),
            ));
        }

        return $inserter($contents, $block);
    }

    /**
     * @param array<string, mixed> $metadata
     * @param array<int, array{value:string,method:string,label:string,ability:string}> $definitions
     */
    private function renderStatusAction(string $module, array $metadata, array $definitions): string
    {
        $namespace = $this->moduleNestedNamespace($module, 'Application\\Actions', $metadata);
        $modelImport = $this->nestedClassImport($module, 'Infrastructure\\Eloquent', $metadata, $metadata['model']);
        $metadata['status_values'] = array_column($definitions, 'value');

        return (new StatusActionClassRenderer())->render($metadata, $namespace, $modelImport);
    }

    /** @param array<string, mixed> $metadata */
    private function renderControllerStatusBlock(array $metadata, array $definition): string
    {
        $parent = $metadata['parent_resource'] ?? null;
        $parentSignature = is_array($parent) ? "string \${$parent['parameter_name']},\n        " : '';
        $parentArgument = is_array($parent) ? ", [\n                    '{$parent['foreign_key']}' => \${$parent['parameter_name']},\n                ]" : '';
        $detailQueryParentArgument = $this->detailQueryParentArgument($parent);
        $start = "    // <scaffold-action:controller status={$definition['value']}>";
        $end = "    // </scaffold-action:controller status={$definition['value']}>";

        return <<<PHP
{$start}
    public function {$definition['method']}(
        {$parentSignature}string \${$metadata['parameter_name']},
        {$metadata['detail_query']} \$query,
        {$metadata['status_action']} \$action,
        Request \$request,
    ): JsonResponse {
        \$model = \$query->execute(\${$metadata['parameter_name']}{$detailQueryParentArgument});

        if (! \$model instanceof {$metadata['model']}) {
            return \$this->error('{$metadata['entity']} not found.', 404);
        }

        Gate::authorize('{$definition['ability']}', \$model);

        return \$this->success(
            {$metadata['resource']}::make(
                \$action->execute(
                    (string) \${$metadata['parameter_name']},
                    '{$definition['value']}',
                    \$request->header('X-Request-Id'){$parentArgument}
                )
            )->resolve(\$request),
            '{$metadata['entity']} status {$definition['label']} updated successfully.'
        );
    }
{$end}
PHP;
    }

    /** @param array<string, mixed> $metadata */
    private function renderRouteStatusBlock(string $module, array $metadata, array $definition): string
    {
        $constraint = $this->routeConstraint($metadata);
        $permissionPrefix = $this->permissionPrefix($module, $metadata);

        return <<<PHP
        // <scaffold-action:route status={$definition['value']}>
        Route::post('{{$metadata['parameter_name']}}/{$definition['value']}', '{$definition['method']}')
            ->name('{$definition['method']}'){$constraint}
            ->middleware('permission:{$permissionPrefix}.{$definition['method']}');
        // </scaffold-action:route status={$definition['value']}>
PHP;
    }

    /** @param array<string, mixed> $metadata */
    private function renderPolicyStatusBlock(array $metadata, array $definition): string
    {
        return <<<PHP
    // <scaffold-action:policy status={$definition['value']}>
    public function {$definition['ability']}(Authenticatable \$actor, {$metadata['model']} \$model): bool
    {
        return \$this->canMutateModel(\$actor, \$model);
    }
    // </scaffold-action:policy status={$definition['value']}>
PHP;
    }

    private function ensureUseImport(string $contents, string $import, string $path): string
    {
        if (preg_match('/^use\s+'.preg_quote($import, '/').'\s*;/m', $contents) === 1) {
            return $contents;
        }

        $shortName = Str::afterLast($import, '\\');
        if (preg_match('/^use\s+(?<import>[^;]+\\\\'.preg_quote($shortName, '/').')\s*;/m', $contents, $match) === 1) {
            throw new RuntimeException(sprintf(
                'Import [%s] berkonflik dengan [%s] pada [%s].',
                $import,
                (string) ($match['import'] ?? $shortName),
                $this->relativePath($path),
            ));
        }

        $updated = preg_replace('/^(namespace\s+[^;]+;\R)/m', "$1\nuse {$import};\n", $contents, 1);

        if (! is_string($updated) || $updated === $contents) {
            throw new RuntimeException(sprintf('Gagal menambahkan import pada [%s].', $this->relativePath($path)));
        }

        return $updated;
    }

    private function insertBeforeLastClassBrace(string $contents, string $block, string $path): string
    {
        $position = strrpos($contents, '}');

        if ($position === false) {
            throw new RuntimeException(sprintf('Penutup class tidak ditemukan pada [%s].', $this->relativePath($path)));
        }

        return rtrim(substr($contents, 0, $position))."\n\n{$block}\n".substr($contents, $position);
    }

    private function insertBeforeRouteGroupEnd(string $contents, string $block, string $path): string
    {
        $position = strrpos($contents, '    });');

        if ($position === false) {
            throw new RuntimeException(sprintf('Penutup route group tidak ditemukan pada [%s].', $this->relativePath($path)));
        }

        return rtrim(substr($contents, 0, $position))."\n\n{$block}\n".substr($contents, $position);
    }

    private function insertBeforePolicyHelpers(string $contents, string $block, string $path): string
    {
        $position = strpos($contents, '    private function isSystemActor(');

        if ($position === false) {
            throw new RuntimeException(sprintf('Titik sisip policy tidak ditemukan pada [%s].', $this->relativePath($path)));
        }

        return rtrim(substr($contents, 0, $position))."\n\n{$block}\n\n".substr($contents, $position);
    }

    /** @param array<string, mixed>|null $parent */
    private function detailQueryParentArgument(?array $parent): string
    {
        return is_array($parent)
            ? ", [\n                '{$parent['foreign_key']}' => \${$parent['parameter_name']},\n            ]"
            : '';
    }

    /** @return array<string, string> */
    private function artifactPaths(string $module, array $metadata): array
    {
        return [
            'model' => $this->moduleNestedFilePath($module, 'Infrastructure/Eloquent', $metadata, $metadata['model'].'.php'),
            'resource' => $this->moduleNestedFilePath($module, 'Presentation/Http/Resources', $metadata, $metadata['resource'].'.php'),
            'controller' => $this->moduleNestedFilePath($module, 'Presentation/Http/Controllers', $metadata, $metadata['controller'].'.php'),
            'detail_query' => $this->moduleNestedFilePath($module, 'Application/Queries', $metadata, $metadata['detail_query'].'.php'),
            'route' => $this->modulePath($module).'/Presentation/Routes/'.$metadata['route_file'],
            'policy' => $this->moduleNestedFilePath($module, 'Domain/Policies', $metadata, $metadata['policy'].'.php'),
            'action' => $this->moduleNestedFilePath($module, 'Application/Actions', $metadata, $metadata['status_action'].'.php'),
        ];
    }

    private function metadataFactory(): ModuleCrudScaffoldV4MetadataFactory
    {
        return $this->metadataFactory ?? new ModuleCrudScaffoldV4MetadataFactory(
            $this->inspector,
            new RelatedModelClassResolverV4($this->files, $this->basePath()),
        );
    }

    private function definitions(): StatusActionDefinitionFactory
    {
        return $this->definitionFactory ?? new StatusActionDefinitionFactory();
    }

    private function modulePath(string $module): string
    {
        return $this->basePath().'/app/Modules/'.$module;
    }

    private function basePath(): string
    {
        return rtrim($this->basePath ?? base_path(), '/');
    }

    private function moduleNestedFilePath(string $module, string $basePath, array $metadata, string $filename): string
    {
        $path = $this->modulePath($module).'/'.$basePath;
        $suffix = trim((string) ($metadata['folder_path_suffix'] ?? ''), '/');

        return $path.($suffix !== '' ? '/'.$suffix : '').'/'.$filename;
    }

    private function moduleNestedNamespace(string $module, string $baseNamespace, array $metadata): string
    {
        $namespace = 'App\\Modules\\'.$module.'\\'.$baseNamespace;
        $suffix = trim((string) ($metadata['folder_namespace_suffix'] ?? ''), '\\');

        return $namespace.($suffix !== '' ? '\\'.$suffix : '');
    }

    private function nestedClassImport(string $module, string $baseNamespace, array $metadata, string $class): string
    {
        return $this->moduleNestedNamespace($module, $baseNamespace, $metadata).'\\'.$class;
    }

    private function permissionPrefix(string $module, array $metadata): string
    {
        $moduleSlug = strtoupper($module) === $module ? strtolower($module) : Str::snake($module);

        return $moduleSlug.'.'.$metadata['permission_slug'];
    }

    private function routeConstraint(array $metadata): string
    {
        return match (strtolower((string) ($metadata['primary_column']['type_name'] ?? ''))) {
            'int2', 'int4', 'int8', 'integer', 'bigint', 'smallint' => "\n            ->whereNumber('{$metadata['parameter_name']}')",
            'uuid' => "\n            ->whereUuid('{$metadata['parameter_name']}')",
            default => '',
        };
    }

    private function writeFile(string $path, string $contents, StatusActionScaffoldOptions $options, CrudScaffoldResult $result): void
    {
        if ($options->dryRun) {
            $result->addPlanned($path);

            return;
        }

        $this->files->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $contents);
        $result->addWritten($path);
    }

    private function replaceFile(string $path, string $contents, StatusActionScaffoldOptions $options, CrudScaffoldResult $result): void
    {
        if ($this->files->get($path) === $contents) {
            $result->addSkipped($path);

            return;
        }

        if ($options->dryRun) {
            $result->addPlanned($path);

            return;
        }

        $this->files->put($path, $contents);
        $result->addUpdated($path);
    }

    private function normalizeTableName(string $table): string
    {
        return str_contains($table, '.') ? (string) Str::afterLast($table, '.') : $table;
    }

    private function relativePath(string $path): string
    {
        return str_replace($this->basePath().'/', '', $path);
    }
}
