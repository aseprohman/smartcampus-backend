<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\PermissionGroupResolver;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use InvalidArgumentException;

final readonly class SyncRoutePermissionsAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamCacheService $cacheService,
        private IamAuditLoggerService $auditLogger,
        private PermissionGroupResolver $groupResolver,
    ) {}

    public function execute(
        iterable $routePermissions,
        bool $replaceExisting = false,
        ?string $actorId = null,
        ?callable $afterCommit = null,
        ?string $permissionModule = null,
    ): array
    {
        $before = $this->snapshotAll();

        $summary = $this->transactions->run(function () use ($routePermissions, $replaceExisting, $actorId, $before, $permissionModule): array {
            $routeRecords = [];
            $routePermissionRecords = [];
            $seenKeys = [];
            $seenProtectedKeys = [];
            $touchedPermissionCodes = [];
            $createdPermissionCodes = [];
            $routesUpserted = 0;
            $routesUpdated = 0;
            $routePermissionsUpserted = 0;
            $routePermissionsDeleted = 0;
            $protectedRoutesCount = 0;
            $publicRoutesCount = 0;

            foreach ($routePermissions as $routePermission) {
                $normalized = $this->normalizeRoutePermission($routePermission);
                $normalized['method'] = strtoupper($normalized['method']);
                $normalized['uri_pattern'] = trim($normalized['uri_pattern']);
                $normalized['module'] = $this->routeModule($normalized);
                $normalized['updated_at'] = now();

                if ($normalized['is_protected']) {
                    [$permission, $created] = $this->resolveOrCreatePermissionGroup($normalized);
                    $normalized['permission_id'] = (string) $permission->id;
                    $touchedPermissionCodes[] = $normalized['permission_code'];
                    if ($created) {
                        $createdPermissionCodes[] = $normalized['permission_code'];
                    }
                    $protectedRoutesCount++;
                } else {
                    $normalized['permission_id'] = null;
                    $publicRoutesCount++;
                }

                $routeAttributes = $this->routeAttributesForPersistence($normalized);

                $existingIamRoute = IamRoutes::query()
                    ->where('method', $normalized['method'])
                    ->where('uri_pattern', $normalized['uri_pattern'])
                    ->first();
                $iamRoute = IamRoutes::query()->updateOrCreate(
                    [
                        'method' => $normalized['method'],
                        'uri_pattern' => $normalized['uri_pattern'],
                    ],
                    $routeAttributes
                );

                $routesUpserted++;
                if (
                    $existingIamRoute instanceof IamRoutes
                    && (
                        (array_key_exists('module', $routeAttributes) && (string) $existingIamRoute->module !== (string) $routeAttributes['module'])
                        || (array_key_exists('route_name', $routeAttributes) && (string) $existingIamRoute->route_name !== (string) $routeAttributes['route_name'])
                        || (array_key_exists('is_protected', $routeAttributes) && (bool) $existingIamRoute->is_protected !== (bool) $routeAttributes['is_protected'])
                        || (array_key_exists('permission_code', $routeAttributes) && (string) ($existingIamRoute->getAttribute('permission_code') ?? '') !== (string) $routeAttributes['permission_code'])
                        || (array_key_exists('metadata', $routeAttributes) && (array) ($existingIamRoute->metadata ?? []) !== (array) $routeAttributes['metadata'])
                    )
                ) {
                    $routesUpdated++;
                }

                $seenKeys[] = $this->routeKey($normalized['method'], $normalized['uri_pattern']);

                $routeRecords[] = $iamRoute->refresh();

                if ($normalized['is_protected']) {
                    $route = IamRoutesPermissions::query()->updateOrCreate(
                        [
                            'id_iam_routes' => $iamRoute->getKey(),
                        ],
                        [
                            'permission_code' => $normalized['permission_code'],
                            'id_iam_permissions' => $normalized['permission_id'],
                        ]
                    );
                    $seenProtectedKeys[] = $this->routeKey($normalized['method'], $normalized['uri_pattern']);
                    $routePermissionsUpserted++;
                    $routePermissionRecords[] = $route->refresh();
                } else {
                    $routePermissionsDeleted += IamRoutesPermissions::query()
                        ->where('id_iam_routes', $iamRoute->getKey())
                        ->delete();
                }
            }

            $deletedCount = 0;
            if ($replaceExisting) {
                $existingRoutes = IamRoutes::query()
                    ->get()
                    ->filter(fn (IamRoutes $route): bool => $permissionModule === null || $permissionModule === '' || (string) $route->module === $permissionModule);

                $staleRoutes = $existingRoutes
                    ->filter(function (IamRoutes $existingRoute) use ($seenKeys): bool {
                        $routeKey = $this->routeKey((string) $existingRoute->method, (string) $existingRoute->uri_pattern);

                        return ! in_array($routeKey, $seenKeys, true);
                    })
                    ->values();

                $staleProtectedRoutes = IamRoutesPermissions::query()
                    ->with('route')
                    ->get()
                    ->filter(function (IamRoutesPermissions $routePermission) use ($permissionModule): bool {
                        if ($permissionModule === null || $permissionModule === '') {
                            return true;
                        }

                        return (string) ($routePermission->route?->module ?? '') === $permissionModule;
                    });

                foreach ($staleProtectedRoutes as $routePermission) {
                    $route = $routePermission->route;
                    if (! $route instanceof IamRoutes) {
                        $routePermissionsDeleted++;
                        $routePermission->delete();
                        continue;
                    }

                    $routeKey = $this->routeKey((string) $route->method, (string) $route->uri_pattern);

                    if (in_array($routeKey, $seenProtectedKeys, true)) {
                        continue;
                    }

                    $routePermissionsDeleted++;
                    $routePermission->delete();
                }

                foreach ($staleRoutes as $staleRoute) {
                    $routePermissionsDeleted += IamRoutesPermissions::query()
                        ->where('id_iam_routes', $staleRoute->getKey())
                        ->delete();

                    $staleRoute->delete();
                    $deletedCount++;
                }
            }

            $actorPayload = [
                'action' => 'iam.route_permissions.synced',
                'actor_id' => $actorId,
                'before' => $before,
                'routes' => $routePermissionRecords,
                'route_records' => $routeRecords,
                'deleted_count' => $deletedCount,
                'touched_permission_codes' => array_values(array_unique(array_filter($touchedPermissionCodes))),
                'created_permission_codes' => array_values(array_unique(array_filter($createdPermissionCodes))),
                'scope_module' => $permissionModule,
                'routes_scanned' => count($seenKeys),
                'routes_upserted' => $routesUpserted,
                'routes_updated' => $routesUpdated,
                'routes_deleted' => $deletedCount,
                'route_permissions_upserted' => $routePermissionsUpserted,
                'route_permissions_deleted' => $routePermissionsDeleted,
                'protected_routes_count' => $protectedRoutesCount,
                'public_routes_count' => $publicRoutesCount,
            ];

            return $actorPayload;
        });

        $this->cacheService->invalidateRoutePermissions();
        foreach ($summary['touched_permission_codes'] ?? [] as $permissionCode) {
            $this->cacheService->invalidatePermission((string) $permissionCode);
        }

        $this->dispatchHook($afterCommit, $summary);

        return $summary;
    }

    private function normalizeRoutePermission(mixed $routePermission): array
    {
        if ($routePermission instanceof IamRoutesPermissions) {
            return [
                'method' => $routePermission->method,
                'uri_pattern' => $routePermission->uri_pattern,
                'permission_code' => $routePermission->permission_code,
                'permission_id' => $routePermission->id_iam_permissions,
                'route_name' => $routePermission->route_name,
            ];
        }

        if (is_object($routePermission)) {
            $routePermission = get_object_vars($routePermission);
        }

        if (! is_array($routePermission)) {
            throw new InvalidArgumentException('Route permission payload must be an array or model-like object.');
        }

        $method = trim((string) Arr::get($routePermission, 'method', ''));
        $uriPattern = trim((string) Arr::get($routePermission, 'uri_pattern', ''));
        $permissionCode = trim((string) Arr::get($routePermission, 'permission_code', ''));
        $permissionId = trim((string) Arr::get($routePermission, 'permission_id', ''));
        $permissionGroupCode = trim((string) Arr::get($routePermission, 'permission_group_code', ''));
        $permissionGroupId = trim((string) Arr::get($routePermission, 'permission_group_id', ''));
        $routeName = trim((string) Arr::get($routePermission, 'route_name', ''));

        if ($method === '' || $uriPattern === '') {
            throw new InvalidArgumentException('Route permission requires method and uri_pattern.');
        }

        $isProtected = Arr::get($routePermission, 'is_protected');
        $isProtected = is_bool($isProtected)
            ? $isProtected
            : ($permissionCode !== '' || $permissionId !== '');

        if ($isProtected && $permissionCode === '' && $permissionId === '') {
            throw new InvalidArgumentException('Route permission requires permission_code or permission_id.');
        }

        return [
            'method' => strtoupper($method),
            'uri_pattern' => $uriPattern,
            'permission_code' => $permissionCode === '' ? null : Str::lower($permissionCode),
            'permission_id' => $permissionId,
            'permission_group_code' => Str::lower($permissionGroupCode),
            'permission_group_id' => $permissionGroupId,
            'route_name' => $routeName === '' ? null : $routeName,
            'is_protected' => $isProtected,
            'metadata' => Arr::get($routePermission, 'metadata', []),
        ];
    }

    /**
     * @return array{0: Permission, 1: bool}
     */
    private function resolveOrCreatePermissionGroup(array $routePermission): array
    {
        $permissionCode = trim((string) ($routePermission['permission_code'] ?? ''));
        $groupId = trim((string) ($routePermission['permission_group_id'] ?? $routePermission['permission_id'] ?? ''));
        $groupCode = trim((string) ($routePermission['permission_group_code'] ?? ''));

        if ($permissionCode === '') {
            throw new InvalidArgumentException('Referenced permission does not exist or is inactive.');
        }

        $group = $this->groupResolver->resolveOrCreateGroupForCapability($permissionCode, $groupId, $groupCode);
        $created = (bool) (($group->metadata['created_via'] ?? null) === 'iam_permission_group_resolver');

        $group->description = sprintf(
            'Permission group for route capabilities under [%s.%s].',
            (string) $group->module,
            (string) $group->category
        );
        $group->status = 'active';
        $group->is_assignable = true;
        $group->metadata = array_merge(is_array($group->metadata) ? $group->metadata : [], [
            'kind' => 'group',
            'source' => 'route_permission_sync',
        ]);
        $group->save();

        return [$group->refresh(), $created];
    }

    private function routeKey(string $method, string $uriPattern): string
    {
        return strtoupper($method) . ':' . trim($uriPattern);
    }

    /**
     * @param  array<string, mixed>  $normalized
     * @return array<string, mixed>
     */
    private function routeAttributesForPersistence(array $normalized): array
    {
        $attributes = [];

        if ($this->tableColumnExists('iam_routes', 'module')) {
            $attributes['module'] = $normalized['module'];
        }

        if ($this->tableColumnExists('iam_routes', 'route_name')) {
            $attributes['route_name'] = $normalized['route_name'] ?? null;
        }

        if ($this->tableColumnExists('iam_routes', 'is_protected')) {
            $attributes['is_protected'] = $normalized['is_protected'];
        }

        if ($this->tableColumnExists('iam_routes', 'permission_code')) {
            $attributes['permission_code'] = $this->routeCatalogPermissionCode($normalized);
        }

        if ($this->tableColumnExists('iam_routes', 'metadata')) {
            $attributes['metadata'] = [
                'source' => 'route_permission_sync',
                'kind' => $normalized['is_protected'] ? 'protected' : 'public',
            ];
        }

        return $attributes;
    }

    private function dispatchHook(?callable $afterCommit, array $payload): void
    {
        $after = $this->snapshotAll();

        $this->auditLogger->recordMutation(
            action: (string) ($payload['action'] ?? 'iam.route_permissions.synced'),
            entity: 'iam_route_catalog',
            before: $payload['before'] ?? [],
            after: $after,
            context: [
                'actor_id' => $payload['actor_id'] ?? null,
                'entity_type' => 'iam_route_catalog',
            ],
            metadata: [
                'deleted_count' => $payload['deleted_count'] ?? 0,
                'touched_permission_codes' => $payload['touched_permission_codes'] ?? [],
                'created_permission_codes' => $payload['created_permission_codes'] ?? [],
                'scope_module' => $payload['scope_module'] ?? null,
                'routes_scanned' => $payload['routes_scanned'] ?? 0,
                'routes_upserted' => $payload['routes_upserted'] ?? 0,
                'routes_updated' => $payload['routes_updated'] ?? 0,
                'routes_deleted' => $payload['routes_deleted'] ?? 0,
                'route_permissions_upserted' => $payload['route_permissions_upserted'] ?? 0,
                'route_permissions_deleted' => $payload['route_permissions_deleted'] ?? 0,
                'protected_routes_count' => $payload['protected_routes_count'] ?? 0,
                'public_routes_count' => $payload['public_routes_count'] ?? 0,
            ],
            summary: 'IAM routes permissions synced',
        );

        if ($afterCommit === null) {
            return;
        }

        $afterCommit($payload);
    }

    /**
     * @return array{routes: array<int, array{method: string, uri_pattern: string, route_name: ?string, module: ?string, is_protected: bool}>, route_permissions: array<int, array{method: string, uri_pattern: string, route_name: ?string, permission_id: string, permission_code: string}>}
     */
    private function snapshotAll(): array
    {
        return [
            'routes' => IamRoutes::query()
                ->orderBy('id')
                ->get()
                ->map(static fn (IamRoutes $route): array => [
                    'method' => (string) $route->method,
                    'uri_pattern' => (string) $route->uri_pattern,
                    'route_name' => $route->route_name,
                    'module' => $route->module,
                    'is_protected' => (bool) $route->is_protected,
                ])
                ->values()
                ->all(),
            'route_permissions' => IamRoutesPermissions::query()
                ->with('route')
                ->orderBy('id')
                ->get()
                ->map(static fn (IamRoutesPermissions $route): array => [
                    'method' => (string) $route->method,
                    'uri_pattern' => (string) $route->uri_pattern,
                    'route_name' => $route->route_name,
                    'permission_id' => (string) $route->id_iam_permissions,
                    'permission_code' => (string) $route->permission_code,
                ])
                ->values()
                ->all(),
        ];
    }

    private function permissionModule(string $permissionCode): string
    {
        $segments = array_values(array_filter(explode('.', Str::lower($permissionCode)), static fn (string $segment): bool => $segment !== ''));

        return $segments[0] ?? 'iam';
    }

    private function routeModule(array $routePermission): string
    {
        $permissionCode = trim((string) ($routePermission['permission_code'] ?? ''));
        if ($permissionCode !== '') {
            return $this->permissionModule($permissionCode);
        }

        $routeName = trim((string) ($routePermission['route_name'] ?? ''));
        if ($routeName !== '') {
            $segments = array_values(array_filter(explode('.', Str::lower($routeName)), static fn (string $segment): bool => $segment !== ''));

            return $segments[0] ?? 'general';
        }

        return 'general';
    }

    /**
     * @param array<string, mixed> $routePermission
     */
    private function routeCatalogPermissionCode(array $routePermission): string
    {
        $permissionCode = trim((string) ($routePermission['permission_code'] ?? ''));
        if ($permissionCode !== '') {
            return $permissionCode;
        }

        $routeName = trim((string) ($routePermission['route_name'] ?? ''));
        if ($routeName !== '') {
            return Str::lower(str_replace('-', '_', $routeName)).'.public';
        }

        $method = Str::lower(trim((string) ($routePermission['method'] ?? '')));
        $uriPattern = trim((string) ($routePermission['uri_pattern'] ?? ''));
        $slug = Str::of($uriPattern)
            ->replace('/', '.')
            ->replace(['{', '}', '-'], '')
            ->replaceMatches('/[^a-zA-Z0-9._]+/', '_')
            ->trim('._')
            ->lower()
            ->value();

        return trim('public.'.$method.'.'.$slug, '.');
    }

    private function tableColumnExists(string $table, string $column): bool
    {
        static $columnPresence = [];

        $key = $table.':'.$column;

        if (array_key_exists($key, $columnPresence)) {
            return $columnPresence[$key];
        }

        try {
            return $columnPresence[$key] = app('db')->connection()->getSchemaBuilder()->hasColumn($table, $column);
        } catch (\Throwable) {
            return $columnPresence[$key] = false;
        }
    }
}
