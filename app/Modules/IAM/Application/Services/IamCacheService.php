<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleAccessScopeRules;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserAccessScopes;
use Closure;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\RedisStore;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final class IamCacheService
{
    private const DEFAULT_TTL_SECONDS = 3600;

    private IamRedisKeyFactory $keys;

    private ?IamCacheDiagnosticLogger $diagnostics;

    public function __construct(?IamRedisKeyFactory $keys = null, ?IamCacheDiagnosticLogger $diagnostics = null)
    {
        $this->keys = $keys
            ?? (app()->bound(IamRedisKeyFactory::class) ? app(IamRedisKeyFactory::class) : new IamRedisKeyFactory);
        $this->diagnostics = $diagnostics
            ?? (app()->bound(IamCacheDiagnosticLogger::class) ? app(IamCacheDiagnosticLogger::class) : null);
    }

    /**
     * @param  Closure(): array<string, mixed>  $resolver
     * @return array<string, mixed>
     */
    public function rememberAuthorizationSummary(
        string $userId,
        Closure $resolver,
        ?int $ttlSeconds = null
    ): array {
        $snapshot = $this->rememberUserLoginSnapshotByIdentifier(
            $userId,
            function (array $identity) use ($resolver): array {
                $summary = $resolver();

                return [
                    'uid' => $identity['uid'],
                    'user_id' => $identity['user_id'],
                    'username' => $identity['username'],
                    'profile' => [],
                    'mahasiswa' => null,
                    'dosenstaff' => null,
                    'pmbcalon' => null,
                    'permissions' => array_values($summary['permission_codes'] ?? []),
                    'roles' => array_values($summary['role_codes'] ?? []),
                    'scopes' => [],
                    'menus' => array_values($summary['menus'] ?? []),
                    'summary' => $summary,
                    'cached_at' => now()->toISOString(),
                ];
            },
            $ttlSeconds
        );

        return is_array($snapshot['summary'] ?? null) ? $snapshot['summary'] : [];
    }

    /**
     * @param  Closure(): array<string, mixed>  $resolver
     * @return array<string, mixed>
     */
    public function rememberUserLoginSnapshot(
        string $uid,
        Closure $resolver,
        ?int $ttlSeconds = null
    ): array {
        $uid = trim($uid);

        if ($uid === '') {
            $value = $resolver();

            return is_array($value) ? $value : [];
        }

        $key = $this->userLoginCacheKey($uid);
        $cacheHit = Cache::has($key);
        $ttl = $ttlSeconds ?? $this->loginSnapshotCacheTtlSeconds();

        $value = Cache::remember($key, $this->cacheTtl($ttl), $resolver);

        $this->recordCacheLookup($cacheHit, 'login_snapshot', [
            'uid' => $uid,
            'cache_key' => $key,
        ]);

        return is_array($value) ? $value : [];
    }

    /**
     * @param  Closure(array{uid:string,user_id:string,username:?string}): array<string, mixed>  $resolver
     * @return array<string, mixed>
     */
    public function rememberUserLoginSnapshotByIdentifier(
        string $identifier,
        Closure $resolver,
        ?int $ttlSeconds = null
    ): array {
        $identity = $this->resolveUserCacheIdentity($identifier);

        return $this->rememberUserLoginSnapshot(
            $identity['uid'],
            fn (): array => $resolver($identity),
            $ttlSeconds
        );
    }

    /**
     * @param  Closure(): array<string, array<string, mixed>>  $resolver
     * @return array<string, array<string, mixed>>
     */
    public function rememberRouteCatalog(
        Closure $resolver,
        ?int $ttlSeconds = null
    ): array {
        $key = $this->routeCatalogCacheKey();
        $cacheHit = Cache::has($key);
        $ttl = config('iam.cache_ttl', self::DEFAULT_TTL_SECONDS);

        $value = Cache::remember($key, $this->cacheTtl($ttl), $resolver);

        $this->recordCacheLookup($cacheHit, 'route_catalog', [
            'cache_key' => $key,
        ]);

        return is_array($value) ? $value : [];
    }

    public function userLoginCacheKey(string $uid): string
    {
        return $this->keys->userLoginSnapshotKey($uid);
    }

    public function routeCatalogCacheKey(): string
    {
        return $this->keys->routeCatalogKey();
    }

    public function forgetUserLoginSnapshot(string $uid): bool
    {
        $uid = trim($uid);

        if ($uid === '') {
            return false;
        }

        return Cache::forget($this->userLoginCacheKey($uid));
    }

    /**
     * @return array{login_snapshot:string}
     */
    public function currentUserPermissionCacheKeys(string $identifier): array
    {
        $identity = $this->resolveUserCacheIdentity($identifier);

        return [
            'login_snapshot' => $this->userLoginCacheKey($identity['uid']),
        ];
    }

    /**
     * @return array{
     *     login_snapshot_key:string,
     *     login_snapshot_existed:bool,
     *     login_snapshot_deleted:bool,
     *     deleted_count:int
     * }
     */
    public function deleteCurrentUserPermissionCacheKeys(string $identifier): array
    {
        $keys = $this->currentUserPermissionCacheKeys($identifier);
        $loginSnapshotExisted = Cache::has($keys['login_snapshot']);
        $loginSnapshotDeleted = Cache::forget($keys['login_snapshot']);

        return [
            'login_snapshot_key' => $keys['login_snapshot'],
            'login_snapshot_existed' => $loginSnapshotExisted,
            'login_snapshot_deleted' => $loginSnapshotDeleted,
            'deleted_count' => (int) $loginSnapshotExisted,
        ];
    }

    public function effectivePermissionCacheKey(
        string $userId,
        string $permissionCode,
        array $roleIds = [],
        array $scopeContext = []
    ): string {
        return $this->currentUserPermissionCacheKeys($userId)['login_snapshot'];
    }

    public function routePermissionCacheKey(string $method, string $uriPattern): string
    {
        return $this->routeCatalogCacheKey();
    }

    /**
     * @param  Closure(): array<string, array<string, mixed>>  $resolver
     * @return array<string, mixed>|null
     */
    public function routePermissionFromCatalog(
        string $method,
        string $uriPattern,
        Closure $resolver,
        ?int $ttlSeconds = null
    ): ?array {
        $catalog = $this->rememberRouteCatalog($resolver, $ttlSeconds);
        $entry = $catalog[$this->normalizeRouteCatalogKey($method, $uriPattern)] ?? null;

        return is_array($entry) ? $entry : null;
    }

    /**
     * @return array{
     *     uid:string,
     *     permission_code:string,
     *     cached_at:?string,
     *     ttl:?int,
     *     status:bool,
     *     found:bool
     * }
     */
    public function findPermissionInLoginSnapshot(string $uid, string $permissionCode): array
    {
        $uid = trim($uid);
        $permissionCode = $this->normalizePermissionCode($permissionCode);
        $key = $this->userLoginCacheKey($uid);
        $status = Cache::has($key);

        if (! $status) {
            return [
                'uid' => $uid,
                'permission_code' => $permissionCode,
                'cached_at' => null,
                'ttl' => null,
                'status' => false,
                'found' => false,
            ];
        }

        $payload = Cache::get($key);

        if (! is_array($payload)) {
            return [
                'uid' => $uid,
                'permission_code' => $permissionCode,
                'cached_at' => null,
                'ttl' => $this->readCacheTtl($key),
                'status' => true,
                'found' => false,
            ];
        }

        $permissions = $this->normalizePermissionList($payload['permissions'] ?? []);
        $summaryPermissions = $this->normalizePermissionList(data_get($payload, 'summary.permission_codes', []));

        return [
            'uid' => $uid,
            'permission_code' => $permissionCode,
            'cached_at' => is_scalar($payload['cached_at'] ?? null) ? trim((string) $payload['cached_at']) ?: null : null,
            'ttl' => $this->readCacheTtl($key),
            'status' => true,
            'found' => in_array($permissionCode, $permissions, true)
                || in_array($permissionCode, $summaryPermissions, true),
        ];
    }

    /**
     * Read the authorization state already materialized in the IAM cache.
     * This method never warms or rebuilds either cache entry.
     *
     * @return array{
     *     uid:string,
     *     login_snapshot_key:string,
     *     route_catalog_key:string,
     *     login_snapshot_cached:bool,
     *     route_catalog_cached:bool,
     *     cached_at:?string,
     *     ttl:?int,
     *     permissions:array<int, string>,
     *     routes:array<int, array{method:string,uri_pattern:string,permission_code:string}>
     * }
     */
    public function activeAccessFromCache(string $uid): array
    {
        $uid = trim($uid);
        $loginSnapshotKey = $this->userLoginCacheKey($uid);
        $routeCatalogKey = $this->routeCatalogCacheKey();
        $loginSnapshotCached = Cache::has($loginSnapshotKey);
        $routeCatalogCached = Cache::has($routeCatalogKey);
        $snapshot = $loginSnapshotCached ? Cache::get($loginSnapshotKey) : null;
        $catalog = $routeCatalogCached ? Cache::get($routeCatalogKey) : null;

        $snapshot = is_array($snapshot) ? $snapshot : [];
        $catalog = is_array($catalog) ? $catalog : [];
        $permissions = array_values(array_unique([
            ...$this->normalizePermissionList($snapshot['permissions'] ?? []),
            ...$this->normalizePermissionList(data_get($snapshot, 'summary.permission_codes', [])),
        ]));
        sort($permissions);
        $permissionSet = array_fill_keys($permissions, true);
        $routes = [];

        foreach ($catalog as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $permissionCode = $this->normalizePermissionCode($entry['permission_code'] ?? null);
            $method = strtoupper(trim((string) ($entry['method'] ?? '')));
            $uriPattern = trim((string) ($entry['uri_pattern'] ?? ''));

            if ($permissionCode === null || $method === '' || $uriPattern === '' || ! isset($permissionSet[$permissionCode])) {
                continue;
            }

            $routes[] = [
                'method' => $method,
                'uri_pattern' => $uriPattern,
                'permission_code' => $permissionCode,
            ];
        }

        usort($routes, static fn (array $left, array $right): int => [
            $left['uri_pattern'],
            $left['method'],
        ] <=> [
            $right['uri_pattern'],
            $right['method'],
        ]);

        return [
            'uid' => $uid,
            'login_snapshot_key' => $loginSnapshotKey,
            'route_catalog_key' => $routeCatalogKey,
            'login_snapshot_cached' => $loginSnapshotCached,
            'route_catalog_cached' => $routeCatalogCached,
            'cached_at' => is_scalar($snapshot['cached_at'] ?? null) ? trim((string) $snapshot['cached_at']) ?: null : null,
            'ttl' => $loginSnapshotCached ? $this->readCacheTtl($loginSnapshotKey) : null,
            'permissions' => $permissions,
            'routes' => $routes,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function cacheKeyPatterns(): array
    {
        return $this->keys->cacheKeyPatterns();
    }

    public function invalidateUser(string $userId): void
    {
        $this->afterCommitOrNow(function () use ($userId): void {
            $this->deleteCurrentUserPermissionCacheKeys($userId);
        });
    }

    public function invalidateUserPermissions(string $userId): void
    {
        $this->invalidateUser($userId);
    }

    public function invalidateRole(string $roleId): void
    {
        $this->afterCommitOrNow(function () use ($roleId): void {
            $this->forgetUsersByRole($roleId);
        });
    }

    public function invalidateRolePermissions(string $roleId): void
    {
        $this->invalidateRole($roleId);
    }

    public function invalidatePermission(string $permissionCode): void
    {
        $this->afterCommitOrNow(function (): void {
            Cache::forget($this->routeCatalogCacheKey());
        });
    }

    public function invalidateMenus(): void
    {
        $this->afterCommitOrNow(function (): void {
            $this->deleteAllUserLoginSnapshots();
        });
    }

    public function invalidateUsersByRole(string $roleId): void
    {
        $this->afterCommitOrNow(function () use ($roleId): void {
            $this->forgetUsersByRole($roleId);
        });
    }

    public function invalidateUsersByPermission(string $permissionId): void
    {
        $this->afterCommitOrNow(function () use ($permissionId): void {
            $permission = IamPermissions::query()->find($permissionId);

            if (! $permission instanceof IamPermissions) {
                return;
            }

            Cache::forget($this->routeCatalogCacheKey());

            foreach ($permission->roles()->pluck('iam_roles.id')->all() as $roleId) {
                $this->forgetUsersByRole((string) $roleId);
            }

            foreach ($permission->users()->pluck('iam_users.id')->all() as $userId) {
                $this->deleteCurrentUserPermissionCacheKeys((string) $userId);
            }
        });
    }

    public function invalidateRoutePermissions(?string $permissionCode = null): void
    {
        $this->afterCommitOrNow(function (): void {
            Cache::forget($this->routeCatalogCacheKey());
        });
    }

    public function invalidateScopeType(string $accessScopeTypeId): void
    {
        $this->afterCommitOrNow(function () use ($accessScopeTypeId): void {
            $this->forgetUsersByScopeType($accessScopeTypeId);
        });
    }

    public function invalidateUsersByScopeType(string $scopeTypeId): void
    {
        $this->afterCommitOrNow(function () use ($scopeTypeId): void {
            $this->forgetUsersByScopeType($scopeTypeId);
        });
    }

    public function dispatchPermissionInvalidationJob(string $correlationId, array $targets, ?string $reason = null): void
    {
        DB::afterCommit(function () use ($correlationId, $targets, $reason): void {
            $normalizedTargets = $this->normalizeInvalidationTargets($targets);

            $this->diagnostics?->recordInvalidationDispatched($normalizedTargets, $reason, $correlationId);

            foreach ($normalizedTargets as $target) {
                $this->invalidateTarget($target);
            }
        });
    }

    public function jobIdempotencyKey(string $correlationId, array $targets = [], ?string $reason = null): string
    {
        return $this->keys->jobIdempotency(
            'invalidate-perm-cache',
            $correlationId,
            [
                'targets' => $this->normalizeInvalidationTargets($targets),
                'reason' => $this->normalizeNullableString($reason),
            ],
        );
    }

    public function normalizeRouteCatalogKey(string $method, string $uriPattern): string
    {
        return strtoupper(trim($method)).':'.trim($uriPattern);
    }

    private function cacheTtl(?int $ttlSeconds): int
    {
        return max((int) ($ttlSeconds ?? config('iam.cache.ttl_seconds', config('iam.cache_ttl', self::DEFAULT_TTL_SECONDS))), 1);
    }

    private function loginSnapshotCacheTtlSeconds(): int
    {
        return max((int) config('iam.login_snapshot_cache_ttl_minutes', 200) * 60, 1);
    }

    private function readCacheTtl(string $key): ?int
    {
        $store = Cache::getStore();

        if (! $store instanceof RedisStore) {
            return null;
        }

        try {
            $ttl = $store->connection()->ttl($store->getPrefix().$key);
        } catch (Throwable) {
            return null;
        }

        if (! is_int($ttl)) {
            $ttl = is_numeric($ttl) ? (int) $ttl : null;
        }

        if ($ttl === null || $ttl < 0) {
            return null;
        }

        return $ttl;
    }

    /**
     * @return array{uid:string,user_id:string,username:?string}
     */
    private function resolveUserCacheIdentity(string $identifier): array
    {
        $identifier = trim($identifier);

        if ($identifier === '') {
            return [
                'uid' => 'empty',
                'user_id' => '',
                'username' => null,
            ];
        }

        try {
            $user = IamUsers::query()
                ->withTrashed()
                ->select(['id', 'uid', 'username'])
                ->where(function ($query) use ($identifier): void {
                    if (ctype_digit($identifier)) {
                        $query->whereKey((int) $identifier);
                    } else {
                        $query->where('uid', $identifier);
                    }
                })
                ->orWhere('uid', $identifier)
                ->first();

            if ($user instanceof IamUsers && filled($user->uid)) {
                return [
                    'uid' => (string) $user->uid,
                    'user_id' => (string) $user->getKey(),
                    'username' => $user->username !== null ? (string) $user->username : null,
                ];
            }
        } catch (Throwable) {
        }

        return [
            'uid' => $identifier,
            'user_id' => $identifier,
            'username' => null,
        ];
    }

    private function forgetUsersByRole(string $roleId): void
    {
        $role = IamRoles::query()->find($roleId);

        if (! $role instanceof IamRoles) {
            return;
        }

        foreach ($role->users()->pluck('iam_users.id')->all() as $userId) {
            $this->deleteCurrentUserPermissionCacheKeys((string) $userId);
        }
    }

    private function forgetUsersByScopeType(string $scopeTypeId): void
    {
        foreach (IamUserAccessScopes::query()->where('id_iam_access_scope_types', $scopeTypeId)->pluck('id_iam_users')->all() as $userId) {
            $this->deleteCurrentUserPermissionCacheKeys((string) $userId);
        }

        foreach (IamRoleAccessScopeRules::query()->where('id_iam_access_scope_types', $scopeTypeId)->pluck('id_iam_roles')->all() as $roleId) {
            $this->forgetUsersByRole((string) $roleId);
        }
    }

    private function deleteAllUserLoginSnapshots(): void
    {
        $store = Cache::getStore();

        if ($store instanceof ArrayStore) {
            Cache::flush();

            return;
        }

        if (! $store instanceof RedisStore) {
            Cache::flush();

            return;
        }

        $connection = $store->connection();
        $pattern = $store->getPrefix().'iam:login:*';
        $cursor = null;

        do {
            $scanResult = $connection->scan($cursor, [
                'match' => $pattern,
                'count' => 1000,
            ]);

            if ($scanResult === false) {
                break;
            }

            [$cursor, $keys] = $scanResult;

            if (is_array($keys) && $keys !== []) {
                $connection->del(...$keys);
            }
        } while ($cursor !== 0 && $cursor !== '0');
    }

    private function afterCommitOrNow(callable $callback): void
    {
        try {
            if (app()->bound('db') && DB::transactionLevel() > 0) {
                DB::afterCommit($callback);

                return;
            }
        } catch (Throwable) {
        }

        $callback();
    }

    /**
     * @param  array<int, array{type:string,identifier:string}>  $targets
     * @return array<int, array{type:string,identifier:string}>
     */
    private function normalizeInvalidationTargets(array $targets): array
    {
        $normalized = [];

        foreach ($targets as $target) {
            $type = $this->normalizeKeySegment(strtolower(trim((string) ($target['type'] ?? ''))));
            $identifier = trim((string) ($target['identifier'] ?? ''));

            if ($type === 'empty' || $identifier === '') {
                continue;
            }

            $normalized[] = [
                'type' => $type,
                'identifier' => $identifier,
            ];
        }

        $normalized = array_values(array_unique($normalized, SORT_REGULAR));

        usort($normalized, static function (array $left, array $right): int {
            $typeComparison = strcmp($left['type'], $right['type']);

            if ($typeComparison !== 0) {
                return $typeComparison;
            }

            return strcmp($left['identifier'], $right['identifier']);
        });

        return $normalized;
    }

    /**
     * @param array{type:string,identifier:string} $target
     */
    private function invalidateTarget(array $target): void
    {
        match ($target['type']) {
            'user' => $this->invalidateUser($target['identifier']),
            'role' => $this->invalidateRole($target['identifier']),
            'permission' => $this->invalidatePermission($target['identifier']),
            'menu' => $this->invalidateMenus(),
            'route', 'route-permission' => $this->invalidateRoutePermissions($target['identifier'] === '*' ? null : $target['identifier']),
            'scope-type' => $this->invalidateScopeType($target['identifier']),
            default => null,
        };
    }

    private function normalizeKeySegment(string $value): string
    {
        $value = trim($value);

        if ($value === '') {
            return 'empty';
        }

        return preg_replace('/[^A-Za-z0-9_.:-]/', '_', $value) ?? 'segment';
    }

    private function normalizeNullableString(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @param  mixed  $permissions
     * @return array<int, string>
     */
    private function normalizePermissionList(mixed $permissions): array
    {
        if (! is_array($permissions)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(
            fn (mixed $permission): string => $this->normalizePermissionCode($permission),
            $permissions
        ))));
    }

    private function normalizePermissionCode(mixed $permissionCode): string
    {
        return Str::lower(trim((string) $permissionCode));
    }

    private function recordCacheLookup(bool $cacheHit, string $area, array $metadata): void
    {
        if ($cacheHit) {
            $this->diagnostics?->recordHit($area, $metadata);

            return;
        }

        $this->diagnostics?->recordMiss($area, $metadata);
    }
}
