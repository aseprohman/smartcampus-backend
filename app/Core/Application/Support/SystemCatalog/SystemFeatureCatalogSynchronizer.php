<?php

namespace App\Core\Application\Support\SystemCatalog;

use App\Core\Infrastructure\Eloquent\SystemFeature;
use App\Core\Infrastructure\Eloquent\SystemModule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use ReflectionClass;
use RuntimeException;

final class SystemFeatureCatalogSynchronizer
{
    public function synchronize(bool $reset = false): SystemFeatureSyncResult
    {
        $moduleDirectories = Collection::make(File::directories(app_path('Modules')))
            ->sort()
            ->values();
        $validModuleCount = 0;
        $warnings = [];
        $moduleCreatedCount = 0;
        $moduleUpdatedCount = 0;
        $featureCreatedCount = 0;
        $featureUpdatedCount = 0;
        $featureCount = 0;

        if ($reset) {
            $this->resetCatalogTables();
        }

        foreach ($moduleDirectories as $moduleDirectory) {
            $moduleName = basename($moduleDirectory);

            if (! $this->isValidModuleDirectory($moduleDirectory, $moduleName)) {
                continue;
            }

            $validModuleCount++;

            [$module, $moduleCreated, $moduleUpdated] = $this->upsertModule($moduleName);
            $moduleCreatedCount += $moduleCreated;
            $moduleUpdatedCount += $moduleUpdated;

            [$features, $featureWarnings] = $this->scanFeaturesForModule($moduleName);
            $warnings = array_merge($warnings, $featureWarnings);
            $featureCount += count($features);

            foreach ($features as $feature) {
                [$created, $updated, $upsertWarnings] = $this->upsertFeature($module, $feature);
                $featureCreatedCount += $created;
                $featureUpdatedCount += $updated;
                $warnings = array_merge($warnings, $upsertWarnings);
            }
        }

        return new SystemFeatureSyncResult(
            moduleCount: $validModuleCount,
            moduleCreatedCount: $moduleCreatedCount,
            moduleUpdatedCount: $moduleUpdatedCount,
            featureCount: $featureCount,
            featureCreatedCount: $featureCreatedCount,
            featureUpdatedCount: $featureUpdatedCount,
            warnings: array_values(array_unique($warnings)),
        );
    }

    private function resetCatalogTables(): void
    {
        DB::transaction(function (): void {
            DB::statement('TRUNCATE TABLE system_features, system_modules RESTART IDENTITY CASCADE');
        });
    }

    private function isValidModuleDirectory(string $moduleDirectory, string $moduleName): bool
    {
        if (! File::isDirectory($moduleDirectory)) {
            return false;
        }

        $serviceProvider = $moduleDirectory.'/Infrastructure/'.$moduleName.'ServiceProvider.php';
        $apiRoutes = $moduleDirectory.'/Presentation/Routes/api.php';

        return File::exists($serviceProvider) || File::exists($apiRoutes);
    }

    /**
     * @return array{0: SystemModule, 1: int, 2: int}
     */
    private function upsertModule(string $moduleName): array
    {
        $namespace = sprintf('App\\Modules\\%s', $moduleName);
        $module = SystemModule::query()->where('module', $moduleName)->first();

        if (! $module instanceof SystemModule) {
            $module = new SystemModule();
            $module->module = $moduleName;
            $module->namespace = $namespace;
            $module->description = null;
            $module->is_system = false;
            $module->is_active = true;
            $module->save();

            return [$module->refresh(), 1, 0];
        }

        $dirty = false;

        if ((string) ($module->namespace ?? '') !== $namespace) {
            $module->namespace = $namespace;
            $dirty = true;
        }

        if ($dirty) {
            $module->save();

            return [$module->refresh(), 0, 1];
        }

        return [$module, 0, 0];
    }

    /**
     * @return array{0: array<int, array{features_folder: string, namespace: string, description: array<string, string>}>, 1: array<int, string>}
     */
    private function scanFeaturesForModule(string $moduleName): array
    {
        $routesDirectory = app_path(sprintf('Modules/%s/Presentation/Routes', $moduleName));
        if (! File::isDirectory($routesDirectory)) {
            return [[], []];
        }

        $featureMap = [];
        $warnings = [];
        $routeFiles = Collection::make(File::allFiles($routesDirectory))
            ->filter(static fn (\SplFileInfo $file): bool => Str::lower($file->getExtension()) === 'php')
            ->sortBy(static fn (\SplFileInfo $file): string => $file->getPathname())
            ->values();
        $rootRouteFilesDetected = false;
        $subfolderFeatureKeys = [];

        foreach ($routeFiles as $file) {
            $relativePath = str_replace($routesDirectory.DIRECTORY_SEPARATOR, '', $file->getPathname());
            $normalizedRelativePath = str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);

            if ($this->shouldSkipRouteFile($normalizedRelativePath)) {
                continue;
            }

            if ($this->isRootRouteFile($normalizedRelativePath)) {
                $rootRouteFilesDetected = true;
                continue;
            }

            $subfolderFeatureKeys[] = $this->featureKeyFromRoutePath($moduleName, $normalizedRelativePath);
        }

        $subfolderFeatureKeys = array_values(array_unique($subfolderFeatureKeys));

        foreach ($subfolderFeatureKeys as $featureKey) {
            $featureName = Str::after($featureKey, $moduleName.'.');
            $controllers = $this->controllersForSubfolderFeature($moduleName, $featureName);
            if ($controllers === []) {
                $warnings[] = sprintf('Tidak ada controller ditemukan untuk feature [%s].', $featureKey);
                continue;
            }

            $featureMap[$featureKey] = [
                'features_folder' => $featureKey,
                'namespace' => sprintf('App\\Modules\\%s\\Presentation\\Routes\\%s', $moduleName, $featureName),
                'description' => $this->buildDescriptionMap($controllers, $warnings),
            ];
        }

        if ($rootRouteFilesDetected) {
            $rootFeatureKey = sprintf('%s.%s', $moduleName, $moduleName);
            $rootControllers = $this->controllersForRootFeature($moduleName);

            if ($rootControllers === []) {
                $warnings[] = sprintf('Tidak ada controller root ditemukan untuk feature [%s].', $rootFeatureKey);
            } else {
                $featureMap[$rootFeatureKey] = [
                    'features_folder' => $rootFeatureKey,
                    'namespace' => sprintf('App\\Modules\\%s\\Presentation\\Routes', $moduleName),
                    'description' => $this->buildDescriptionMap($rootControllers, $warnings),
                ];
            }
        }

        return [array_values($featureMap), $warnings];
    }

    private function shouldSkipRouteFile(string $relativePath): bool
    {
        $basename = Str::lower(pathinfo($relativePath, PATHINFO_FILENAME));

        return in_array($basename, ['api', 'web'], true);
    }

    private function isRootRouteFile(string $relativePath): bool
    {
        return ! str_contains($relativePath, '/');
    }

    private function featureKeyFromRoutePath(string $moduleName, string $relativePath): string
    {
        $segments = array_values(array_filter(explode('/', $relativePath), static fn (string $segment): bool => $segment !== ''));
        $feature = count($segments) > 1
            ? $segments[0]
            : pathinfo($segments[0] ?? 'feature', PATHINFO_FILENAME);

        return sprintf('%s.%s', $moduleName, Str::studly($feature));
    }

    /**
     * @return array<int, string>
     */
    private function controllersForRootFeature(string $moduleName): array
    {
        $controllersDirectory = app_path(sprintf('Modules/%s/Presentation/Http/Controllers', $moduleName));
        if (! File::isDirectory($controllersDirectory)) {
            return [];
        }

        return Collection::make(File::files($controllersDirectory))
            ->filter(static fn (\SplFileInfo $file): bool => Str::lower($file->getExtension()) === 'php')
            ->reject(static fn (\SplFileInfo $file): bool => $file->getFilename() === '.gitkeep')
            ->map(fn (\SplFileInfo $file): string => sprintf(
                'App\\Modules\\%s\\Presentation\\Http\\Controllers\\%s',
                $moduleName,
                pathinfo($file->getFilename(), PATHINFO_FILENAME)
            ))
            ->sort()
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function controllersForSubfolderFeature(string $moduleName, string $featureName): array
    {
        $controllersDirectory = app_path(sprintf(
            'Modules/%s/Presentation/Http/Controllers/%s',
            $moduleName,
            $featureName
        ));

        if (! File::isDirectory($controllersDirectory)) {
            return [];
        }

        return Collection::make(File::allFiles($controllersDirectory))
            ->filter(static fn (\SplFileInfo $file): bool => Str::lower($file->getExtension()) === 'php')
            ->map(function (\SplFileInfo $file) use ($moduleName, $controllersDirectory, $featureName): string {
                $relativePath = str_replace($controllersDirectory.DIRECTORY_SEPARATOR, '', $file->getPathname());
                $relativeClass = str_replace(DIRECTORY_SEPARATOR, '\\', preg_replace('/\.php$/', '', $relativePath) ?? $relativePath);

                return sprintf(
                    'App\\Modules\\%s\\Presentation\\Http\\Controllers\\%s\\%s',
                    $moduleName,
                    $featureName,
                    $relativeClass
                );
            })
            ->sort()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $controllers
     * @param  array<int, string>  $warnings
     * @return array<string, string>
     */
    private function buildDescriptionMap(array $controllers, array &$warnings): array
    {
        $descriptionMap = [];

        foreach ($controllers as $controllerClass) {
            $description = $this->controllerDescription($controllerClass);

            if ($description === null) {
                $warnings[] = sprintf('Controller [%s] tidak memiliki DESCRIPTION.', $controllerClass);
                continue;
            }

            $descriptionMap[$controllerClass] = $description;
        }

        ksort($descriptionMap);

        return $descriptionMap;
    }

    private function controllerDescription(string $controllerClass): ?string
    {
        if (! class_exists($controllerClass)) {
            return null;
        }

        $reflection = new ReflectionClass($controllerClass);
        if (! $reflection->hasConstant('DESCRIPTION')) {
            return null;
        }

        $description = $reflection->getConstant('DESCRIPTION');
        $normalized = trim((string) $description);

        return $normalized === '' ? null : $normalized;
    }

    /**
     * @param  array{features_folder: string, namespace: string, description: array<string, string>}  $feature
     * @return array{0: int, 1: int, 2: array<int, string>}
     */
    private function upsertFeature(SystemModule $module, array $feature): array
    {
        $featureModel = SystemFeature::query()
            ->where('id_system_modules', $module->getKey())
            ->where('features_folder', $feature['features_folder'])
            ->first();

        if (! $featureModel instanceof SystemFeature) {
            $featureModel = new SystemFeature();
            $featureModel->id_system_modules = $module->getKey();
            $featureModel->features_folder = $feature['features_folder'];
            $featureModel->namespace = $feature['namespace'];
            $featureModel->description = $feature['description'];
            $featureModel->is_system = false;
            $featureModel->is_active = true;
            $featureModel->save();

            return [1, 0, []];
        }

        $dirty = false;

        if ((string) ($featureModel->namespace ?? '') !== $feature['namespace']) {
            $featureModel->namespace = $feature['namespace'];
            $dirty = true;
        }

        $existingDescription = is_array($featureModel->description) ? $featureModel->description : [];
        ksort($existingDescription);
        $incomingDescription = $feature['description'];
        ksort($incomingDescription);

        if ($existingDescription !== $incomingDescription) {
            $featureModel->description = $incomingDescription;
            $dirty = true;
        }

        if ($dirty) {
            $featureModel->save();

            return [0, 1, []];
        }

        return [0, 0, []];
    }
}
