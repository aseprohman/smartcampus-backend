<?php

namespace App\Modules\IAM\Application\Services;

use App\Core\Infrastructure\Eloquent\SystemFeature;
use App\Core\Infrastructure\Eloquent\SystemModule;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Routing\Router;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class IamPermissionSyncService
{
    /**
     * @var array<string, bool>
     */
    private array $columnPresence = [];

    /**
     * @var array<string, SystemModule>|null
     */
    private ?array $moduleCatalog = null;

    /**
     * @var array<string, SystemFeature>|null
     */
    private ?array $featureCatalog = null;

    public function __construct(
        private readonly Router $router,
    ) {}

    /**
     * @return array<string, int>
     */
    public function sync(): array
    {
        $routesScanned = 0;
        $routesSkipped = 0;
        $mappingMissing = 0;
        $groupSnapshots = [];
        $routeSnapshots = [];

        foreach ($this->router->getRoutes() as $route) {
            if (! $route instanceof LaravelRoute) {
                continue;
            }

            $permissionCode = $this->permissionCode($route);

            if ($permissionCode === null) {
                continue;
            }

            $routesScanned++;

            $mapping = $this->resolveCatalogMapping($route, $permissionCode);

            if ($mapping === null) {
                $mappingMissing++;
                $routesSkipped++;

                continue;
            }

            $groupKind = $this->resolveGroupKind($route, $permissionCode);
            $snapshotKey = $this->snapshotKey(
                (int) $mapping['module']->getKey(),
                (int) $mapping['feature']->getKey(),
                $groupKind
            );
            $routeKey = $this->routeKey($route);

            if (array_key_exists($snapshotKey, $groupSnapshots)) {
                $routeSnapshots[$routeKey] = [
                    'route' => $this->routePayload($route, $permissionCode),
                    'permission_snapshot_key' => $snapshotKey,
                ];

                continue;
            }

            $groupSnapshots[$snapshotKey] = $this->permissionPayload(
                $mapping['module'],
                $mapping['feature'],
                $groupKind
            );
            $routeSnapshots[$routeKey] = [
                'route' => $this->routePayload($route, $permissionCode),
                'permission_snapshot_key' => $snapshotKey,
            ];
        }

        return DB::transaction(function () use ($groupSnapshots, $routeSnapshots, $routesScanned, $routesSkipped, $mappingMissing): array {
            /** @var Collection<string, Permission> $existingGenerated */
            $existingGenerated = IamPermissions::query()
                ->where('is_generated', true)
                ->get()
                ->keyBy(fn (IamPermissions $permission): string => $this->snapshotKeyFromPermission($permission));

            $groupsCreated = 0;
            $groupsUpdated = 0;
            $groupsUnchanged = 0;

            foreach ($groupSnapshots as $snapshotKey => $payload) {
                $existing = $existingGenerated->get($snapshotKey);

                if (! $existing instanceof IamPermissions) {
                    $permission = new IamPermissions;
                    $permission->fill($payload);
                    $permission->save();
                    $existingGenerated->put($snapshotKey, $permission);
                    $groupsCreated++;

                    continue;
                }

                if (! $this->permissionHasChanges($existing, $payload)) {
                    $groupsUnchanged++;

                    continue;
                }

                $existing->fill($payload);
                $existing->save();
                $groupsUpdated++;
            }

            $managedPermissionIds = $existingGenerated
                ->map(fn (IamPermissions $permission): int => (int) $permission->getKey())
                ->values()
                ->all();

            /** @var Collection<string, RoutePermission> $existingBindings */
            $existingBindings = IamRoutesPermissions::query()
                ->with(['route', 'permission'])
                ->get()
                ->filter(fn (IamRoutesPermissions $binding): bool => $binding->route instanceof IamRoutes)
                ->keyBy(fn (IamRoutesPermissions $binding): string => $this->routeKeyFromBinding($binding));

            foreach ($routeSnapshots as $routeKey => $snapshot) {
                /** @var Permission|null $permission */
                $permission = $existingGenerated->get($snapshot['permission_snapshot_key']);

                if (! $permission instanceof IamPermissions) {
                    continue;
                }

                $route = $this->ensureIamRoute($snapshot['route']);
                $binding = $existingBindings->get($routeKey);

                if ($binding instanceof IamRoutesPermissions && $this->isManualContextOverride($binding)) {
                    continue;
                }

                if (! $binding instanceof IamRoutesPermissions) {
                    IamRoutesPermissions::query()->create([
                        'id_iam_routes' => $route->getKey(),
                        'id_iam_permissions' => $permission->getKey(),
                    ]);

                    continue;
                }

                if ((int) $binding->id_iam_permissions === (int) $permission->getKey()) {
                    continue;
                }

                $binding->id_iam_permissions = $permission->getKey();
                $binding->save();
            }

            foreach ($existingBindings as $routeKey => $binding) {
                if (! in_array((int) $binding->id_iam_permissions, $managedPermissionIds, true)) {
                    continue;
                }

                if (array_key_exists($routeKey, $routeSnapshots)) {
                    continue;
                }

                $binding->delete();
            }

            $groupsDeleted = 0;
            foreach ($existingGenerated as $snapshotKey => $permission) {
                if (array_key_exists($snapshotKey, $groupSnapshots)) {
                    continue;
                }

                IamRoutesPermissions::query()
                    ->where('id_iam_permissions', $permission->getKey())
                    ->delete();
                $permission->delete();
                $groupsDeleted++;
            }

            return [
                'routes_scanned' => $routesScanned,
                'groups_created' => $groupsCreated,
                'groups_updated' => $groupsUpdated,
                'groups_deleted' => $groupsDeleted,
                'groups_unchanged' => $groupsUnchanged,
                'mapping_missing' => $mappingMissing,
                'routes_skipped' => $routesSkipped,
            ];
        });
    }

    private function permissionCode(LaravelRoute $route): ?string
    {
        foreach ($route->gatherMiddleware() as $middleware) {
            if (! str_starts_with($middleware, 'permission:')) {
                continue;
            }

            $permissionCode = Str::lower(trim(substr($middleware, strlen('permission:'))));

            return $permissionCode !== '' ? $permissionCode : null;
        }

        return null;
    }

    /**
     * @return array{method: string, uri_pattern: string, route_name: string|null, module: string, is_protected: bool, permission_code: string, metadata: array<string, mixed>}
     */
    private function routePayload(LaravelRoute $route, string $permissionCode): array
    {
        $methods = array_values(array_filter(array_map(
            static fn (string $method): string => strtoupper(trim($method)),
            $route->methods()
        ), static fn (string $method): bool => $method !== 'HEAD'));

        return [
            'method' => $methods[0] ?? 'GET',
            'uri_pattern' => trim((string) $route->uri()),
            'route_name' => $this->routeName($route),
            'module' => trim((string) explode('.', $permissionCode)[0]) ?: 'general',
            'is_protected' => true,
            'permission_code' => $permissionCode,
            'metadata' => [
                'source' => 'router',
                'route_type' => 'protected',
            ],
        ];
    }

    private function routeName(LaravelRoute $route): ?string
    {
        $name = trim((string) ($route->getName() ?? ''));

        return $name !== '' ? $name : null;
    }

    /**
     * @return array{module: SystemModule, feature: SystemFeature}|null
     */
    private function resolveCatalogMapping(LaravelRoute $route, string $permissionCode): ?array
    {
        $resolved = $this->resolveModuleAndFeatureNames($route, $permissionCode);

        if ($resolved === null) {
            return null;
        }

        $module = $this->moduleCatalog()[Str::lower($resolved['module'])] ?? null;

        if (! $module instanceof SystemModule) {
            return null;
        }

        $featureKey = Str::lower($module->module.'.'.$resolved['feature']);
        $feature = $this->featureCatalog()[$featureKey] ?? null;

        if (! $feature instanceof SystemFeature) {
            return null;
        }

        return [
            'module' => $module,
            'feature' => $feature,
        ];
    }

    /**
     * @return array{module: string, feature: string}|null
     */
    private function resolveModuleAndFeatureNames(LaravelRoute $route, string $permissionCode): ?array
    {
        $controllerClass = $this->controllerClass($route);

        if ($controllerClass !== null) {
            $prefix = 'App\\Modules\\';

            if (str_starts_with($controllerClass, $prefix)) {
                $relative = substr($controllerClass, strlen($prefix));
                $segments = array_values(array_filter(explode('\\', $relative)));

                if (count($segments) >= 3 && ($segments[1] ?? null) === 'Presentation' && ($segments[2] ?? null) === 'Http') {
                    $module = trim((string) ($segments[0] ?? ''));
                    $controllerIndex = array_search('Controllers', $segments, true);
                    $feature = $module;

                    if ($controllerIndex !== false) {
                        $candidate = trim((string) ($segments[$controllerIndex + 1] ?? ''));

                        if ($candidate !== '' && ! str_ends_with($candidate, 'Controller')) {
                            $feature = Str::studly($candidate);
                        }
                    }

                    if ($module !== '') {
                        return [
                            'module' => Str::studly($module),
                            'feature' => Str::studly($feature),
                        ];
                    }
                }
            }
        }

        $module = trim((string) explode('.', $permissionCode)[0]);

        if ($module === '') {
            return null;
        }

        return [
            'module' => Str::studly($module),
            'feature' => Str::studly($module),
        ];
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

    private function resolveGroupKind(LaravelRoute $route, string $permissionCode): string
    {
        $segments = array_values(array_filter(explode('.', $permissionCode), static fn (string $segment): bool => trim($segment) !== ''));
        $action = Str::lower(trim((string) ($segments[array_key_last($segments)] ?? '')));

        if (in_array($action, ['index', 'show'], true)) {
            return 'view';
        }

        if (in_array($action, ['store', 'update', 'destroy'], true)) {
            return 'edit';
        }

        $methods = array_values(array_filter(array_map(
            static fn (string $method): string => strtoupper(trim($method)),
            $route->methods()
        ), static fn (string $method): bool => $method !== 'HEAD'));

        return $methods !== [] && count(array_unique($methods)) === 1 && $methods[0] === 'GET'
            ? 'view'
            : 'edit';
    }

    /**
     * @return array<string, mixed>
     */
    private function permissionPayload(SystemModule $module, SystemFeature $feature, string $groupKind): array
    {
        $featureName = trim((string) Str::after((string) $feature->features_folder, $module->module.'.'));
        $featureName = $featureName !== '' ? $featureName : (string) $module->module;
        $verb = $groupKind === 'view' ? 'lihat' : 'ubah';
        $legacyCode = sprintf(
            '%s.%s.%s',
            Str::lower((string) $module->module),
            Str::snake($featureName),
            $groupKind
        );

        return [
            'name' => sprintf('%s data modul %s fitur %s', $verb, $module->module, $featureName),
            'description' => sprintf('%s data modul %s fitur %s', Str::ucfirst($verb), $module->module, $featureName),
            'id_system_modules' => $module->getKey(),
            'id_system_features' => $feature->getKey(),
            'status' => 'active',
            'is_system' => false,
            'is_assignable' => true,
            'is_generated' => true,
            'metadata' => [
                'managed_by' => 'iam_permissions_sync',
                'group_kind' => $groupKind,
                'source_module' => (string) $module->module,
                'source_feature' => (string) $feature->features_folder,
                'legacy_code' => $legacyCode,
            ],
        ];
    }

    private function permissionHasChanges(IamPermissions $permission, array $payload): bool
    {
        foreach ($payload as $key => $value) {
            $current = $permission->getAttribute($key);

            if ($key === 'metadata') {
                if ((array) ($current ?? []) !== (array) $value) {
                    return true;
                }

                continue;
            }

            if (in_array($key, ['is_system', 'is_assignable', 'is_generated'], true)) {
                if ((bool) $current !== (bool) $value) {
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

    private function snapshotKey(int $moduleId, int $featureId, string $groupKind): string
    {
        return sprintf('%d:%d:%s', $moduleId, $featureId, $groupKind);
    }

    private function routeKey(LaravelRoute $route): string
    {
        $methods = array_values(array_filter(array_map(
            static fn (string $method): string => strtoupper(trim($method)),
            $route->methods()
        ), static fn (string $method): bool => $method !== 'HEAD'));

        return strtoupper(trim((string) ($methods[0] ?? 'GET'))).':'.trim((string) $route->uri());
    }

    private function routeKeyFromBinding(IamRoutesPermissions $binding): string
    {
        return strtoupper(trim((string) ($binding->route?->method ?? 'GET'))).':'.trim((string) ($binding->route?->uri_pattern ?? ''));
    }

    private function isManualContextOverride(IamRoutesPermissions $binding): bool
    {
        return $binding->permission instanceof IamPermissions
            && data_get($binding->permission->metadata, 'managed_by') === 'manual_context_permission';
    }

    private function snapshotKeyFromPermission(IamPermissions $permission): string
    {
        return $this->snapshotKey(
            (int) ($permission->id_system_modules ?? 0),
            (int) ($permission->id_system_features ?? 0),
            Str::lower(trim((string) data_get($permission->metadata, 'group_kind', '')))
        );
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
     * @param  array{method: string, uri_pattern: string, route_name: string|null, module: string, is_protected: bool, permission_code: string, metadata: array<string, mixed>}  $payload
     */
    private function ensureIamRoute(array $payload): IamRoutes
    {
        $attributes = [
            'method' => $payload['method'],
            'uri_pattern' => $payload['uri_pattern'],
        ];

        foreach (['module', 'route_name', 'is_protected', 'metadata', 'permission_code'] as $column) {
            if (! $this->columnExists('iam_routes', $column)) {
                continue;
            }

            $attributes[$column] = $payload[$column];
        }

        /** @var IamRoute|null $existing */
        $existing = IamRoutes::query()
            ->where('method', $payload['method'])
            ->where('uri_pattern', $payload['uri_pattern'])
            ->first();

        if (! $existing instanceof IamRoutes) {
            return IamRoutes::query()->create($attributes);
        }

        $dirty = false;

        foreach ($attributes as $key => $next) {
            if (in_array($key, ['method', 'uri_pattern'], true)) {
                continue;
            }

            $current = $existing->getAttribute($key);

            if ($key === 'metadata') {
                if ((array) ($current ?? []) !== (array) $next) {
                    $existing->setAttribute($key, $next);
                    $dirty = true;
                }

                continue;
            }

            if ($key === 'is_protected') {
                if ((bool) $current !== (bool) $next) {
                    $existing->setAttribute($key, $next);
                    $dirty = true;
                }

                continue;
            }

            if ((string) ($current ?? '') !== (string) ($next ?? '')) {
                $existing->setAttribute($key, $next);
                $dirty = true;
            }
        }

        if ($dirty) {
            $existing->save();
        }

        return $existing;
    }

    private function columnExists(string $table, string $column): bool
    {
        $key = $table.':'.$column;

        if (array_key_exists($key, $this->columnPresence)) {
            return $this->columnPresence[$key];
        }

        try {
            return $this->columnPresence[$key] = DB::connection((new IamRoutes)->getConnectionName())
                ->getSchemaBuilder()
                ->hasColumn($table, $column);
        } catch (\Throwable) {
            return $this->columnPresence[$key] = false;
        }
    }
}
