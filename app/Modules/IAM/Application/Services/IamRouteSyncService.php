<?php

namespace App\Modules\IAM\Application\Services;

use App\Core\Infrastructure\Eloquent\SystemFeature;
use App\Core\Infrastructure\Eloquent\SystemModule;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class IamRouteSyncService
{
    private array $columnPresence = [];

    /**
     * @var array<string, SystemModule>|null
     */
    private ?array $moduleCatalog = null;

    /**
     * @var array<string, SystemFeature>|null
     */
    private ?array $featureCatalog = null;

    /**
     * @var array<string, SystemFeature|false>|null
     */
    private ?array $featureByControllerCatalog = null;

    public function __construct(
        private readonly Router $router,
    ) {}

    /**
     * @return array<string, int|string|null>
     */
    public function sync(?string $module = null): array
    {
        $normalizedModule = $this->normalizeModuleFilter($module);
        $payloads = $this->collectRoutePayloads($normalizedModule);

        return DB::transaction(function () use ($payloads, $normalizedModule): array {
            $existingRoutes = IamRoutes::query()
                ->get()
                ->filter(fn (IamRoutes $route): bool => $normalizedModule === null || (string) $route->module === $normalizedModule)
                ->keyBy(fn (IamRoutes $route): string => $this->routeKey((string) $route->method, (string) $route->uri_pattern));

            $payloadKeys = array_map(
                fn (array $payload): string => $this->routeKey($payload['method'], $payload['uri_pattern']),
                $payloads
            );

            $deleted = 0;
            foreach ($existingRoutes as $existingKey => $existingRoute) {
                if (in_array($existingKey, $payloadKeys, true)) {
                    continue;
                }

                $this->deleteRouteWithBindings($existingRoute);
                $deleted++;
            }

            $created = 0;
            $updated = 0;

            foreach ($payloads as $payload) {
                $key = $this->routeKey($payload['method'], $payload['uri_pattern']);
                $existingRoute = $existingRoutes->get($key);
                $attributes = $this->persistableAttributes($payload);

                if (! $existingRoute instanceof IamRoutes) {
                    IamRoutes::query()->create($attributes);
                    $created++;
                    continue;
                }

                if (! $this->hasRouteChanges($existingRoute, $attributes)) {
                    continue;
                }

                $existingRoute->fill($attributes);
                $existingRoute->save();
                $updated++;
            }

            return [
                'module' => $normalizedModule,
                'routes_scanned' => count($payloads),
                'routes_created' => $created,
                'routes_updated' => $updated,
                'routes_deleted' => $deleted,
                'protected_routes_count' => count(array_filter($payloads, fn (array $payload): bool => $payload['is_protected'] === true)),
                'public_routes_count' => count(array_filter($payloads, fn (array $payload): bool => $payload['is_protected'] === false)),
            ];
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function collectRoutePayloads(?string $module): array
    {
        $payloads = [];

        foreach ($this->router->getRoutes() as $route) {
            if (! $route instanceof LaravelRoute) {
                continue;
            }

            $uri = trim((string) $route->uri());
            if ($uri === '') {
                continue;
            }

            $permissionCode = $this->permissionCode($route);
            $routeName = $this->routeName($route);
            $isProtected = $permissionCode !== null;
            $derivedModule = $this->deriveModule($permissionCode, $routeName);
            $controllerClass = $this->controllerClass($route);

            if ($module !== null && $derivedModule !== $module) {
                continue;
            }

            foreach ($this->filteredMethods($route) as $method) {
                $payloads[$this->routeKey($method, $uri)] = [
                    'method' => $method,
                    'uri_pattern' => $uri,
                    'module' => $derivedModule,
                    'route_name' => $routeName,
                    'permission_code' => $permissionCode,
                    'id_system_features' => $this->resolveSystemFeatureId(
                        $controllerClass,
                        $permissionCode,
                        $routeName
                    ),
                    'is_protected' => $isProtected,
                    'metadata' => [
                        'source' => 'router',
                        'route_type' => $isProtected ? 'protected' : 'public',
                    ],
                ];
            }
        }

        ksort($payloads);

        return array_values($payloads);
    }

    /**
     * @return array<int, string>
     */
    private function filteredMethods(LaravelRoute $route): array
    {
        $methods = array_values(array_unique(array_map(
            static fn (string $method): string => strtoupper(trim($method)),
            $route->methods()
        )));

        return array_values(array_filter($methods, static fn (string $method): bool => $method !== 'HEAD'));
    }

    private function permissionCode(LaravelRoute $route): ?string
    {
        foreach ($route->gatherMiddleware() as $middleware) {
            if (! str_starts_with($middleware, 'permission:')) {
                continue;
            }

            $permissionCode = strtolower(trim(substr($middleware, strlen('permission:'))));

            return $permissionCode !== '' ? $permissionCode : null;
        }

        return null;
    }

    private function routeName(LaravelRoute $route): ?string
    {
        $name = trim((string) ($route->getName() ?? ''));

        return $name !== '' ? $name : null;
    }

    private function controllerClass(LaravelRoute $route): ?string
    {
        $uses = $route->getAction('uses');

        if (is_string($uses) && str_contains($uses, '@')) {
            $controller = trim((string) explode('@', $uses)[0]);

            return class_exists($controller) ? $controller : null;
        }

        $controller = $route->getControllerClass();

        return is_string($controller) && class_exists($controller) ? $controller : null;
    }

    private function deriveModule(?string $permissionCode, ?string $routeName): string
    {
        foreach ([$permissionCode, $routeName] as $candidate) {
            $candidate = strtolower(trim((string) $candidate));

            if ($candidate === '') {
                continue;
            }

            $segment = trim((string) explode('.', $candidate)[0]);

            if ($segment !== '') {
                return $segment;
            }
        }

        return 'general';
    }

    private function resolveSystemFeatureId(?string $controllerClass, ?string $permissionCode, ?string $routeName): ?int
    {
        $feature = $this->resolveSystemFeature($controllerClass, $permissionCode, $routeName);

        return $feature instanceof SystemFeature ? (int) $feature->getKey() : null;
    }

    private function resolveSystemFeature(?string $controllerClass, ?string $permissionCode, ?string $routeName): ?SystemFeature
    {
        $controllerClass = is_string($controllerClass) ? trim($controllerClass) : '';

        if ($controllerClass !== '') {
            $feature = $this->featureByControllerCatalog()[$controllerClass] ?? null;

            if ($feature instanceof SystemFeature) {
                return $feature;
            }

            $names = $this->resolveModuleAndFeatureNamesFromController($controllerClass);

            if ($names !== null) {
                $feature = $this->featureCatalog()[$this->featureKey($names['module'], $names['feature'])] ?? null;

                if ($feature instanceof SystemFeature) {
                    return $feature;
                }
            }

            return null;
        }

        $moduleName = $this->rootModuleCandidate($permissionCode, $routeName);

        if ($moduleName === null) {
            return null;
        }

        return $this->featureCatalog()[$this->featureKey($moduleName, $moduleName)] ?? null;
    }

    /**
     * @return array{module: string, feature: string}|null
     */
    private function resolveModuleAndFeatureNamesFromController(string $controllerClass): ?array
    {
        $prefix = 'App\\Modules\\';

        if (! str_starts_with($controllerClass, $prefix)) {
            return null;
        }

        $relative = substr($controllerClass, strlen($prefix));
        $segments = array_values(array_filter(explode('\\', $relative)));

        if (count($segments) < 4) {
            return null;
        }

        if (($segments[1] ?? null) !== 'Presentation' || ($segments[2] ?? null) !== 'Http') {
            return null;
        }

        $module = trim((string) ($segments[0] ?? ''));
        $controllerIndex = array_search('Controllers', $segments, true);

        if ($module === '' || $controllerIndex === false) {
            return null;
        }

        $featureSegment = trim((string) ($segments[$controllerIndex + 1] ?? ''));

        if ($featureSegment !== '' && ! str_ends_with($featureSegment, 'Controller')) {
            return [
                'module' => Str::studly($module),
                'feature' => Str::studly($featureSegment),
            ];
        }

        return [
            'module' => Str::studly($module),
            'feature' => Str::studly($module),
        ];
    }

    private function rootModuleCandidate(?string $permissionCode, ?string $routeName): ?string
    {
        foreach ([$permissionCode, $routeName] as $candidate) {
            $candidate = trim((string) $candidate);

            if ($candidate === '') {
                continue;
            }

            $segment = trim((string) Str::before($candidate, '.'));

            if ($segment === '') {
                continue;
            }

            $module = $this->moduleCatalog()[Str::lower($segment)] ?? null;

            if ($module instanceof SystemModule) {
                return (string) $module->module;
            }
        }

        return null;
    }

    private function featureKey(string $module, string $feature): string
    {
        return Str::lower(trim($module).'.'.trim($feature));
    }

    private function normalizeModuleFilter(?string $module): ?string
    {
        $normalized = strtolower(trim((string) $module));

        return $normalized !== '' ? $normalized : null;
    }

    private function routeKey(string $method, string $uriPattern): string
    {
        return strtoupper(trim($method)).':'.trim($uriPattern);
    }

    private function deleteRouteWithBindings(IamRoutes $route): void
    {
        IamRoutesPermissions::query()
            ->where('id_iam_routes', $route->getKey())
            ->delete();

        $route->delete();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function persistableAttributes(array $payload): array
    {
        $attributes = [
            'method' => $payload['method'],
            'uri_pattern' => $payload['uri_pattern'],
        ];

        foreach (['module', 'route_name', 'is_protected', 'metadata', 'id_system_features'] as $column) {
            if (! $this->columnExists('iam_routes', $column)) {
                continue;
            }

            $attributes[$column] = $payload[$column];
        }

        if ($this->columnExists('iam_routes', 'permission_code')) {
            $attributes['permission_code'] = $this->compatibilityPermissionCode($payload);
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function hasRouteChanges(IamRoutes $route, array $attributes): bool
    {
        foreach ($attributes as $key => $value) {
            $current = $route->getAttribute($key);

            if ($key === 'metadata') {
                if ((array) ($current ?? []) !== (array) ($value ?? [])) {
                    return true;
                }

                continue;
            }

            if ($key === 'is_protected') {
                if ((bool) $current !== (bool) $value) {
                    return true;
                }

                continue;
            }

            if ($key === 'id_system_features') {
                if ((int) ($current ?? 0) !== (int) ($value ?? 0)) {
                    return true;
                }

                continue;
            }

            if ((string) ($current ?? '') !== (string) ($value ?? '')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function compatibilityPermissionCode(array $payload): string
    {
        $routeName = strtolower(trim((string) ($payload['route_name'] ?? '')));
        $permissionCode = strtolower(trim((string) ($payload['permission_code'] ?? '')));

        if ($permissionCode !== '') {
            return $permissionCode;
        }

        if ($routeName !== '') {
            return $routeName;
        }

        $module = strtolower(trim((string) ($payload['module'] ?? 'general')));
        $uriSlug = trim(str_replace(['/', '{', '}', '-'], ['.', '', '', '_'], (string) $payload['uri_pattern']), '.');
        $uriSlug = strtolower(preg_replace('/[^a-z0-9._]+/', '.', $uriSlug) ?? 'route');

        return trim($module.'.'.strtolower((string) $payload['method']).'.'.$uriSlug, '.');
    }

    private function columnExists(string $table, string $column): bool
    {
        $key = $table.':'.$column;

        if (array_key_exists($key, $this->columnPresence)) {
            return $this->columnPresence[$key];
        }

        try {
            return $this->columnPresence[$key] = DB::connection((new IamRoutes())->getConnectionName())
                ->getSchemaBuilder()
                ->hasColumn($table, $column);
        } catch (Throwable) {
            return $this->columnPresence[$key] = false;
        }
    }

    /**
     * @return array<string, SystemModule>
     */
    private function moduleCatalog(): array
    {
        if ($this->moduleCatalog !== null) {
            return $this->moduleCatalog;
        }

        return $this->moduleCatalog = SystemModule::query()
            ->get()
            ->mapWithKeys(static fn (SystemModule $module): array => [
                Str::lower(trim((string) $module->module)) => $module,
            ])
            ->all();
    }

    /**
     * @return array<string, SystemFeature>
     */
    private function featureCatalog(): array
    {
        if ($this->featureCatalog !== null) {
            return $this->featureCatalog;
        }

        return $this->featureCatalog = SystemFeature::query()
            ->get()
            ->mapWithKeys(static fn (SystemFeature $feature): array => [
                Str::lower(trim((string) $feature->features_folder)) => $feature,
            ])
            ->all();
    }

    /**
     * @return array<string, SystemFeature|false>
     */
    private function featureByControllerCatalog(): array
    {
        if ($this->featureByControllerCatalog !== null) {
            return $this->featureByControllerCatalog;
        }

        $catalog = [];

        foreach ($this->featureCatalog() as $feature) {
            $descriptions = is_array($feature->description) ? $feature->description : [];

            foreach (array_keys($descriptions) as $controllerClass) {
                $controllerClass = trim((string) $controllerClass);

                if ($controllerClass === '') {
                    continue;
                }

                if (! array_key_exists($controllerClass, $catalog)) {
                    $catalog[$controllerClass] = $feature;
                    continue;
                }

                if ($catalog[$controllerClass] instanceof SystemFeature
                    && (int) $catalog[$controllerClass]->getKey() === (int) $feature->getKey()) {
                    continue;
                }

                $catalog[$controllerClass] = false;
            }
        }

        return $this->featureByControllerCatalog = $catalog;
    }
}
