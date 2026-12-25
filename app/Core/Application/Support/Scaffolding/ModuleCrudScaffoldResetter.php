<?php

namespace App\Core\Application\Support\Scaffolding;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use RuntimeException;

final class ModuleCrudScaffoldResetter
{
    public function __construct(
        private readonly SchemaInspectorInterface $inspector,
        private readonly Filesystem $files,
        private readonly ?ModuleCrudScaffoldV3MetadataFactory $metadataFactory = null,
        private readonly ?ScaffoldRoutePermissionCleaner $routePermissionCleaner = null,
        private readonly ?string $basePath = null,
    ) {}

    public function reset(CrudScaffoldResetOptions $options): CrudScaffoldResetResult
    {
        $result = new CrudScaffoldResetResult();
        $module = Str::studly(trim($options->module));

        if ($module === '') {
            throw new RuntimeException('Module name is required.');
        }

        $modulePath = $this->modulePath($module);
        if (! $this->files->isDirectory($modulePath)) {
            throw new RuntimeException(sprintf('Module [%s] tidak ditemukan.', $module));
        }

        $table = trim($options->table);
        if ($table === '') {
            throw new RuntimeException('Option --table wajib diisi.');
        }

        $route = trim($options->route);
        if ($route === '') {
            throw new RuntimeException('Option --route wajib diisi.');
        }

        $folder = $options->folder !== null ? trim($options->folder) : '';

        $scaffoldOptions = new CrudScaffoldV3Options(
            module: $module,
            tables: [$table],
            route: $route,
            folder: $folder !== '' ? $folder : null,
            parent: $options->parent,
            dryRun: $options->dryRun,
            force: $options->force,
            connection: $options->connection,
        );

        $metadata = $this->metadataFactory()->buildResetMetadata($module, $table, $scaffoldOptions);

        $filesToDelete = $this->artifactPaths($module, $metadata);
        $deletedDirectories = [];

        foreach ($filesToDelete as $path) {
            if ($this->deleteFile($path, $options, $result)) {
                $deletedDirectories[] = dirname($path);
            }
        }

        foreach ($this->migrationPaths($module, $metadata['table'], $metadata) as $path) {
            if ($this->deleteFile($path, $options, $result)) {
                $deletedDirectories[] = dirname($path);
            }
        }

        $this->removeRouteInclude($module, (string) $metadata['route_file'], $options, $result);
        $this->removeProviderWiring($module, $metadata, $options, $result);
        $this->routePermissionCleaner()->clean($module, $metadata, $options, $result);
        $this->cleanupEmptyDirectories($modulePath, $deletedDirectories, $options, $result);

        return $result;
    }

    /**
     * @param array<string, mixed> $metadata
     * @return array<int, string>
     */
    private function artifactPaths(string $module, array $metadata): array
    {
        $entity = (string) $metadata['entity'];
        $paths = [
            $this->moduleNestedFilePath($module, 'Infrastructure/Eloquent', $metadata, $metadata['model'].'.php'),
            ...$this->legacyModelArtifactPaths($module, $metadata),
            $this->moduleNestedFilePath($module, 'Domain/Contracts', $metadata, $metadata['repository_interface'].'.php'),
            $this->moduleNestedFilePath($module, 'Application/Repositories', $metadata, $metadata['repository'].'.php'),
            $this->moduleNestedFilePath($module, 'Infrastructure/Repositories', $metadata, $metadata['repository'].'.php'),
            $this->moduleNestedFilePath($module, 'Application/Services', $metadata, $metadata['mutation_service'].'.php'),
            $this->moduleNestedFilePath($module, 'Presentation/Http/Resources', $metadata, $metadata['resource'].'.php'),
            $this->moduleNestedFilePath($module, 'Presentation/Http/Controllers', $metadata, $metadata['controller'].'.php'),
            $this->modulePath($module).'/Presentation/Routes/'.$metadata['route_file'],
            $this->moduleNestedFilePath($module, 'Domain/Policies', $metadata, $metadata['policy'].'.php'),
            $this->moduleNestedFilePath($module, 'Application/Queries', $metadata, $metadata['index_query'].'.php'),
            $this->moduleNestedFilePath($module, 'Application/Queries', $metadata, $metadata['detail_query'].'.php'),
            $this->moduleNestedFilePath($module, 'Application/DTO', $metadata, 'Index'.$entity.'Data.php'),
            $this->moduleNestedFilePath($module, 'Presentation/Http/Requests', $metadata, $metadata['index_request'].'.php'),
            $this->moduleNestedFilePath($module, 'Application/DTO', $metadata, 'Create'.$entity.'Data.php'),
            $this->moduleNestedFilePath($module, 'Application/Actions', $metadata, $metadata['create_action'].'.php'),
            $this->moduleNestedFilePath($module, 'Presentation/Http/Requests', $metadata, $metadata['store_request'].'.php'),
            $this->moduleNestedFilePath($module, 'Application/DTO', $metadata, 'Update'.$entity.'Data.php'),
            $this->moduleNestedFilePath($module, 'Application/Actions', $metadata, $metadata['update_action'].'.php'),
            $this->moduleNestedFilePath($module, 'Presentation/Http/Requests', $metadata, $metadata['update_request'].'.php'),
            $this->moduleNestedFilePath($module, 'Application/Actions', $metadata, $metadata['delete_action'].'.php'),
            $this->moduleNestedFilePath($module, 'Application/Actions', $metadata, $metadata['status_action'].'.php'),
            $this->moduleNestedFilePath($module, 'Application/DTO', $metadata, 'BulkUpsert'.$entity.'ItemData.php'),
            $this->moduleNestedFilePath($module, 'Application/Actions', $metadata, $metadata['bulk_action'].'.php'),
            $this->moduleNestedFilePath($module, 'Presentation/Http/Requests', $metadata, $metadata['bulk_request'].'.php'),
        ];

        $modelBasedResource = $this->moduleNestedFilePath(
            $module,
            'Presentation/Http/Resources',
            $metadata,
            $metadata['model'].'Resource.php'
        );

        if (! in_array($modelBasedResource, $paths, true)) {
            $paths[] = $modelBasedResource;
        }

        return $paths;
    }

    /**
     * @param array<string, mixed> $metadata
     * @return array<int, string>
     */
    private function migrationPaths(string $module, string $table, array $metadata): array
    {
        $migrationDirectory = dirname($this->moduleNestedFilePath($module, 'Infrastructure/Migrations', $metadata, 'placeholder.php'));
        $pattern = $migrationDirectory.'/*_create_'.$table.'_table.php';
        $matches = glob($pattern);

        return $matches === false ? [] : array_values($matches);
    }

    private function deleteFile(string $path, CrudScaffoldResetOptions $options, CrudScaffoldResetResult $result): bool
    {
        if ($options->dryRun) {
            $result->addPlanned($path);

            return false;
        }

        if (! $this->files->exists($path)) {
            $result->addSkipped($path);

            return false;
        }

        $this->files->delete($path);
        $result->addDeleted($path);

        return true;
    }

    private function removeRouteInclude(string $module, string $routeFile, CrudScaffoldResetOptions $options, CrudScaffoldResetResult $result): void
    {
        $path = $this->modulePath($module).'/Presentation/Routes/api.php';
        if (! $this->files->exists($path)) {
            $result->addSkipped($path);

            return;
        }

        $contents = $this->files->get($path);
        $updated = preg_replace(
            '/^[ \t]*require __DIR__\.\'\/'.preg_quote($routeFile, '/').'\';\n?/m',
            '',
            $contents
        );

        if (! is_string($updated) || $updated === $contents) {
            $result->addSkipped($path);

            return;
        }

        $updated = preg_replace("/\n{3,}/", "\n\n", $updated) ?? $updated;

        if ($options->dryRun) {
            $result->addPlanned($path);

            return;
        }

        $this->files->put($path, $updated);
        $result->addUpdated($path);
    }

    /**
     * @param array<string, mixed> $metadata
     */
    private function removeProviderWiring(string $module, array $metadata, CrudScaffoldResetOptions $options, CrudScaffoldResetResult $result): void
    {
        $path = $this->modulePath($module).'/Infrastructure/'.$module.'ServiceProvider.php';
        if (! $this->files->exists($path)) {
            $result->addSkipped($path);

            return;
        }

        $contents = $this->files->get($path);
        $updated = $contents;

        $patterns = [
            '/^use '.preg_quote($this->nestedClassImport($module, 'Domain\\Contracts', $metadata, $metadata['repository_interface']), '/').";\n?/m",
            '/^use '.preg_quote($this->nestedClassImport($module, 'Application\\Repositories', $metadata, $metadata['repository']), '/').";\n?/m",
            '/^use '.preg_quote($this->nestedClassImport($module, 'Infrastructure\\Repositories', $metadata, $metadata['repository']), '/').";\n?/m",
            '/^use '.preg_quote($this->nestedClassImport($module, 'Domain\\Policies', $metadata, $metadata['policy']), '/').";\n?/m",
            '/^use '.preg_quote($this->nestedClassImport($module, 'Infrastructure\\Eloquent', $metadata, $metadata['model']), '/').";\n?/m",
            '/^[ \t]*\\$this->app->bind\\('.preg_quote((string) $metadata['repository_interface'], '/').'::class, '.preg_quote((string) $metadata['repository'], '/')."::class\\);\n?/m",
            '/^[ \t]*'.preg_quote((string) $metadata['model'], '/').'::class => '.preg_quote((string) $metadata['policy'], '/')."::class,\n?/m",
        ];

        foreach ($this->legacyModelImportsAndMappings($module, $metadata) as $pattern) {
            $patterns[] = $pattern;
        }

        foreach ($patterns as $pattern) {
            $updated = preg_replace($pattern, '', $updated) ?? $updated;
        }

        $updated = preg_replace("/\n{3,}/", "\n\n", $updated) ?? $updated;

        if ($updated === $contents) {
            $result->addSkipped($path);

            return;
        }

        if ($options->dryRun) {
            $result->addPlanned($path);

            return;
        }

        $this->files->put($path, $updated);
        $result->addUpdated($path);
    }

    /**
     * @param array<int, string> $lines
     */
    private function removeExactLines(string $path, array $lines, CrudScaffoldResetOptions $options, CrudScaffoldResetResult $result): void
    {
        if (! $this->files->exists($path)) {
            $result->addSkipped($path);

            return;
        }

        $contents = $this->files->get($path);
        $updated = $contents;

        foreach ($lines as $line) {
            $updated = preg_replace('/^'.preg_quote($line, '/')."\n?/m", '', $updated) ?? $updated;
        }

        $updated = preg_replace("/\n{3,}/", "\n\n", $updated) ?? $updated;

        if ($updated === $contents) {
            $result->addSkipped($path);

            return;
        }

        if ($options->dryRun) {
            $result->addPlanned($path);

            return;
        }

        $this->files->put($path, $updated);
        $result->addUpdated($path);
    }

    /**
     * @param array<int, string> $directories
     */
    private function cleanupEmptyDirectories(string $modulePath, array $directories, CrudScaffoldResetOptions $options, CrudScaffoldResetResult $result): void
    {
        if ($options->dryRun) {
            return;
        }

        $directories = array_values(array_unique(array_filter($directories)));
        usort(
            $directories,
            static fn (string $left, string $right): int => substr_count($right, DIRECTORY_SEPARATOR) <=> substr_count($left, DIRECTORY_SEPARATOR)
        );

        foreach ($directories as $directory) {
            $current = $directory;

            while ($current !== $modulePath && Str::startsWith($current, $modulePath)) {
                if (! $this->files->isDirectory($current) || $this->directoryHasFiles($current)) {
                    break;
                }

                $this->files->deleteDirectory($current, false);
                $result->addDeleted($current);
                $current = dirname($current);
            }
        }
    }

    private function directoryHasFiles(string $path): bool
    {
        $items = $this->files->glob($path.'/*');

        return $items !== [] && $items !== false;
    }

    private function modulePath(string $module): string
    {
        return rtrim($this->basePath ?? base_path(), '/').'/app/Modules/'.$module;
    }

    /**
     * @param array<string, mixed> $metadata
     */
    private function moduleNestedFilePath(string $module, string $basePath, array $metadata, string $filename): string
    {
        $path = $this->modulePath($module).'/'.$basePath;
        $suffix = trim((string) ($metadata['folder_path_suffix'] ?? ''), '/');

        if ($suffix !== '') {
            $path .= '/'.$suffix;
        }

        return $path.'/'.$filename;
    }

    /**
     * @param array<string, mixed> $metadata
     */
    private function nestedClassImport(string $module, string $baseNamespace, array $metadata, string $class): string
    {
        $namespace = 'App\\Modules\\'.$module.'\\'.$baseNamespace;
        $suffix = trim((string) ($metadata['folder_namespace_suffix'] ?? ''), '\\');

        if ($suffix !== '') {
            $namespace .= '\\'.$suffix;
        }

        return $namespace.'\\'.$class;
    }

    private function metadataFactory(): ModuleCrudScaffoldV3MetadataFactory
    {
        return $this->metadataFactory ?? new ModuleCrudScaffoldV3MetadataFactory($this->inspector);
    }

    /**
     * @param array<string, mixed> $metadata
     * @return array<int, string>
     */
    private function legacyModelArtifactPaths(string $module, array $metadata): array
    {
        $legacyModel = (string) ($metadata['entity'] ?? '');
        $currentModel = (string) ($metadata['model'] ?? '');

        if ($legacyModel === '' || $legacyModel === $currentModel) {
            return [];
        }

        return [
            $this->moduleNestedFilePath($module, 'Infrastructure/Eloquent', $metadata, $legacyModel.'.php'),
        ];
    }

    /**
     * @param array<string, mixed> $metadata
     * @return array<int, string>
     */
    private function legacyModelImportsAndMappings(string $module, array $metadata): array
    {
        $legacyModel = (string) ($metadata['entity'] ?? '');
        $currentModel = (string) ($metadata['model'] ?? '');

        if ($legacyModel === '' || $legacyModel === $currentModel) {
            return [];
        }

        return [
            '/^use '.preg_quote($this->nestedClassImport($module, 'Infrastructure\\Eloquent', $metadata, $legacyModel), '/').";\n?/m",
            '/^[ \t]*'.preg_quote($legacyModel, '/').'::class => '.preg_quote((string) $metadata['policy'], '/')."::class,\n?/m",
        ];
    }

    private function routePermissionCleaner(): ScaffoldRoutePermissionCleaner
    {
        return $this->routePermissionCleaner ?? new ScaffoldRoutePermissionCleaner();
    }
}
