<?php

namespace App\Core\Application\Support\Scaffolding;

use App\Core\Infrastructure\Eloquent\SystemFeature;
use App\Core\Infrastructure\Eloquent\SystemModule;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use RuntimeException;

final class ModuleFeatureResetter
{
    public function __construct(
        private readonly Filesystem $files,
        private readonly ?string $basePath = null,
    ) {}

    public function reset(ModuleFeatureResetOptions $options): CrudScaffoldResetResult
    {
        $result = new CrudScaffoldResetResult();
        $module = Str::studly(trim($options->module));
        $folderSegments = array_values(array_filter(array_map(
            static fn (string $segment): string => Str::studly(trim($segment)),
            $options->folderSegments,
        )));

        if ($module === '') {
            throw new RuntimeException('Module name is required.');
        }

        if ($folderSegments === []) {
            throw new RuntimeException('Feature folder is required.');
        }

        $modulePath = $this->modulePath($module);
        if (! $this->files->isDirectory($modulePath)) {
            throw new RuntimeException(sprintf('Module [%s] tidak ditemukan.', $module));
        }

        $folderPathSuffix = implode('/', $folderSegments);
        $folderNamespaceSuffix = implode('\\', $folderSegments);

        if (! $this->featureExists($module, $folderSegments)) {
            throw new RuntimeException(sprintf(
                'Folder feature [%s] tidak ditemukan di modul [%s].',
                $folderPathSuffix,
                $module,
            ));
        }

        $deletedDirectories = [];

        foreach ($this->featureDirectories($module, $folderPathSuffix) as $directory) {
            if (! $this->files->isDirectory($directory)) {
                $result->addSkipped($directory);

                continue;
            }

            $files = collect($this->files->allFiles($directory))
                ->map(static fn (\SplFileInfo $file): string => $file->getPathname())
                ->sort()
                ->values()
                ->all();

            foreach ($files as $path) {
                if ($this->deleteFile($path, $options, $result)) {
                    $deletedDirectories[] = dirname($path);
                }
            }

            if ($options->dryRun) {
                $result->addPlanned($directory);
                continue;
            }

            if ($this->files->isDirectory($directory) && ! $this->directoryHasFiles($directory)) {
                $this->files->deleteDirectory($directory, false);
                $result->addDeleted($directory);
                $deletedDirectories[] = dirname($directory);
            }
        }

        $this->removeRouteIncludes($module, $folderPathSuffix, $options, $result);
        $this->removeProviderWiring($module, $folderNamespaceSuffix, $options, $result);
        $this->cleanupCatalog($module, $folderSegments, $options, $result);
        $this->cleanupEmptyDirectories($modulePath, $deletedDirectories, $options, $result);

        return $result;
    }

    /**
     * @return array<int, string>
     */
    private function featureDirectories(string $module, string $folderPathSuffix): array
    {
        $modulePath = $this->modulePath($module);

        return [
            $modulePath.'/Application/Actions/'.$folderPathSuffix,
            $modulePath.'/Application/DTO/'.$folderPathSuffix,
            $modulePath.'/Application/Events/'.$folderPathSuffix,
            $modulePath.'/Application/Jobs/'.$folderPathSuffix,
            $modulePath.'/Application/Listeners/'.$folderPathSuffix,
            $modulePath.'/Application/Queries/'.$folderPathSuffix,
            $modulePath.'/Application/Repositories/'.$folderPathSuffix,
            $modulePath.'/Application/Services/'.$folderPathSuffix,
            $modulePath.'/Domain/Contracts/'.$folderPathSuffix,
            $modulePath.'/Domain/Policies/'.$folderPathSuffix,
            $modulePath.'/Infrastructure/Commands/'.$folderPathSuffix,
            $modulePath.'/Infrastructure/Migrations/'.$folderPathSuffix,
            $modulePath.'/Infrastructure/Eloquent/'.$folderPathSuffix,
            $modulePath.'/Infrastructure/Repositories/'.$folderPathSuffix,
            $modulePath.'/Presentation/Http/Controllers/'.$folderPathSuffix,
            $modulePath.'/Presentation/Http/Requests/'.$folderPathSuffix,
            $modulePath.'/Presentation/Http/Resources/'.$folderPathSuffix,
            $modulePath.'/Presentation/Routes/'.$folderPathSuffix,
        ];
    }

    private function featureExists(string $module, array $folderSegments): bool
    {
        $folderPathSuffix = implode('/', $folderSegments);
        $featureKey = $module.'.'.$folderSegments[array_key_last($folderSegments)];
        $paths = [
            $this->modulePath($module).'/Presentation/Routes/'.$folderPathSuffix,
            $this->modulePath($module).'/Presentation/Http/Controllers/'.$folderPathSuffix,
        ];

        foreach ($paths as $path) {
            if ($this->files->isDirectory($path)) {
                return true;
            }
        }

        $systemModule = SystemModule::query()->where('module', $module)->first();
        if (! $systemModule instanceof SystemModule) {
            return false;
        }

        return SystemFeature::query()
            ->where('id_system_modules', $systemModule->getKey())
            ->where('features_folder', $featureKey)
            ->exists();
    }

    private function deleteFile(string $path, ModuleFeatureResetOptions $options, CrudScaffoldResetResult $result): bool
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

    private function removeRouteIncludes(string $module, string $folderPathSuffix, ModuleFeatureResetOptions $options, CrudScaffoldResetResult $result): void
    {
        $path = $this->modulePath($module).'/Presentation/Routes/api.php';
        if (! $this->files->exists($path)) {
            $result->addSkipped($path);

            return;
        }

        $contents = $this->files->get($path);
        $updated = preg_replace(
            '/^[ \t]*require __DIR__\.\'\/'.preg_quote($folderPathSuffix, '/').'\/[^\'"]+\';\n?/m',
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

    private function removeProviderWiring(string $module, string $folderNamespaceSuffix, ModuleFeatureResetOptions $options, CrudScaffoldResetResult $result): void
    {
        $path = $this->modulePath($module).'/Infrastructure/'.$module.'ServiceProvider.php';
        if (! $this->files->exists($path)) {
            $result->addSkipped($path);

            return;
        }

        $contents = $this->files->get($path);
        $updated = $contents;
        $importPattern = '/^use (App\\\\Modules\\\\'.preg_quote($module, '/').'\\\\[^;]*\\\\'.preg_quote($folderNamespaceSuffix, '/').'\\\\(?P<class>[A-Za-z0-9_]+));\n?/m';

        preg_match_all($importPattern, $contents, $matches, PREG_SET_ORDER);
        $shortNames = [];

        foreach ($matches as $match) {
            $shortNames[] = (string) ($match['class'] ?? '');
        }

        $shortNames = array_values(array_unique(array_filter($shortNames)));
        $updated = preg_replace($importPattern, '', $updated) ?? $updated;

        foreach ($shortNames as $shortName) {
            $updated = preg_replace(
                '/^[ \t]*.*\b'.preg_quote($shortName, '/').'::class\b.*\n?/m',
                '',
                $updated
            ) ?? $updated;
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

    private function cleanupCatalog(string $module, array $folderSegments, ModuleFeatureResetOptions $options, CrudScaffoldResetResult $result): void
    {
        $featureKey = $module.'.'.$folderSegments[array_key_last($folderSegments)];
        $moduleModel = SystemModule::query()->where('module', $module)->first();

        if (! $moduleModel instanceof SystemModule) {
            $result->addSkipped('db:system_modules:'.$module);

            return;
        }

        $feature = SystemFeature::query()
            ->where('id_system_modules', $moduleModel->getKey())
            ->where('features_folder', $featureKey)
            ->first();

        if (! $feature instanceof SystemFeature) {
            $result->addSkipped('db:system_features:'.$featureKey);

            return;
        }

        /** @var EloquentCollection<int, IamPermissions> $permissions */
        $permissions = IamPermissions::withTrashed()
            ->where('id_system_features', $feature->getKey())
            ->get();

        if ($permissions->isEmpty()) {
            $result->addSkipped('db:iam_permissions:'.$featureKey);
        } elseif ($options->dryRun) {
            $result->addPlanned('db:iam_permissions:'.$featureKey);
        } else {
            foreach ($permissions as $permission) {
                $this->cleanupPermissionDependencies($permission);
                $permission->forceDelete();
            }

            $result->addDeleted('db:iam_permissions:'.$featureKey);
        }

        if ($options->dryRun) {
            $result->addPlanned('db:system_features:'.$featureKey);

            return;
        }

        $feature->delete();
        $result->addDeleted('db:system_features:'.$featureKey);
    }

    /**
     * @param array<int, string> $directories
     */
    private function cleanupEmptyDirectories(string $modulePath, array $directories, ModuleFeatureResetOptions $options, CrudScaffoldResetResult $result): void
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

    private function cleanupPermissionDependencies(IamPermissions $permission): void
    {
        $routePermissions = $permission->routePermissions()->get(['id', 'id_iam_routes']);

        if ($routePermissions->isEmpty()) {
            return;
        }

        $routeIds = $routePermissions
            ->pluck('id_iam_routes')
            ->filter(static fn (mixed $routeId): bool => $routeId !== null)
            ->map(static fn (mixed $routeId): int => (int) $routeId)
            ->unique()
            ->values()
            ->all();

        $permission->routePermissions()->delete();

        if ($routeIds === []) {
            return;
        }

        IamRoutes::query()
            ->whereIn('id', $routeIds)
            ->doesntHave('routePermissions')
            ->delete();
    }
}
