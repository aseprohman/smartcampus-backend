<?php

namespace Tests\Modules\IAM\Feature\IAM;

use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class PermissionCacheInvalidationTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::swap(new CacheRepository(new ArrayStore));
    }

    public function test_replace_user_roles_invalidates_target_user_login_snapshot(): void
    {
        if (! $this->routeExists('PUT', 'api/iam/users/{userId}/roles')) {
            $this->markTestSkipped('User role replace route is not registered yet.');
        }

        $actor = $this->createUser([
            'username' => 'cache-user-role-actor',
            'email' => 'cache-user-role-actor@example.test',
        ]);
        $target = $this->createUser([
            'username' => 'cache-user-role-target',
            'email' => 'cache-user-role-target@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'cache_user_role_target',
            'name' => 'Cache User Role Target',
        ]);

        $this->grantRoutePermission($actor, 'iam.user.roles.replace', 'PUT', 'api/iam/users/{userId}/roles');

        $cache = app(IamCacheService::class);
        $cache->rememberUserLoginSnapshot((string) $target->uid, fn (): array => ['uid' => (string) $target->uid, 'summary' => []]);

        $this->actingAs($actor, 'api')->putJson("/api/iam/users/{$target->id}/roles", [
            'role_ids' => [(string) $role->id],
        ])->assertOk();

        self::assertFalse(Cache::has($cache->userLoginCacheKey((string) $target->uid)));
    }

    public function test_replace_user_permissions_invalidates_target_user_login_snapshot(): void
    {
        if (! $this->routeExists('PUT', 'api/iam/users/{userId}/permissions')) {
            $this->markTestSkipped('User permission replace route is not registered yet.');
        }

        $actor = $this->createUser([
            'username' => 'cache-user-permission-actor',
            'email' => 'cache-user-permission-actor@example.test',
        ]);
        $target = $this->createUser([
            'username' => 'cache-user-permission-target',
            'email' => 'cache-user-permission-target@example.test',
        ]);
        $permission = $this->createPermission([
            'code' => 'iam.cache.user.permission',
            'name' => 'Cache User Permission',
        ]);

        $this->grantRoutePermission($actor, 'iam.user.permissions.replace', 'PUT', 'api/iam/users/{userId}/permissions');

        $cache = app(IamCacheService::class);
        $cache->rememberUserLoginSnapshot((string) $target->uid, fn (): array => ['uid' => (string) $target->uid, 'summary' => []]);

        $this->actingAs($actor, 'api')->putJson("/api/iam/users/{$target->id}/permissions", [
            'permissions' => [
                [
                    'permission_id' => (string) $permission->id,
                    'is_allowed' => true,
                ],
            ],
        ])->assertOk();

        self::assertFalse(Cache::has($cache->userLoginCacheKey((string) $target->uid)));
    }

    public function test_sync_route_permissions_invalidates_route_catalog_cache(): void
    {
        if (! $this->routeExists('POST', 'api/iam/route-permissions/sync')) {
            $this->markTestSkipped('Route permission sync route is not registered yet.');
        }

        $actor = $this->createUser([
            'username' => 'cache-route-sync-actor',
            'email' => 'cache-route-sync-actor@example.test',
        ]);
        $targetPermission = $this->createPermission([
            'code' => 'iam.cache.route.synced',
            'name' => 'Cache Route Synced',
        ]);

        $this->grantRoutePermission($actor, 'iam.route_permission.sync', 'POST', 'api/iam/route-permissions/sync');
        $permission = IamPermissions::query()->where('code', 'iam.route_permission.sync')->firstOrFail();
        $this->ensureRoutePermissionExists('iam.route_permission.sync', 'POST', 'api/iam/route-permissions/sync', (string) $permission->id);

        $cache = app(IamCacheService::class);
        Cache::put($cache->routeCatalogCacheKey(), [
            'GET:api/iam/cache/test' => [
                'method' => 'GET',
                'uri_pattern' => 'api/iam/cache/test',
                'permission_code' => 'old.permission',
                'permission_id' => '1',
            ],
        ], 300);

        $this->actingAs($actor, 'api')->postJson('/api/iam/route-permissions/sync', [
            'route_permissions' => [
                [
                    'method' => 'GET',
                    'uri_pattern' => 'api/iam/cache/test',
                    'permission_code' => $targetPermission->code,
                ],
            ],
            'replace_existing' => false,
        ])->assertOk();

        self::assertFalse(Cache::has($cache->routeCatalogCacheKey()));
    }

    private function routeExists(string $method, string $uri): bool
    {
        foreach (app('router')->getRoutes()->getRoutes() as $route) {
            if (! $route instanceof LaravelRoute) {
                continue;
            }

            if ($route->uri() !== $uri) {
                continue;
            }

            if (in_array($method, $route->methods(), true)) {
                return true;
            }
        }

        return false;
    }

    private function createRole(array $attributes = []): IamRoles
    {
        $role = new IamRoles;
        $role->id = (string) ($attributes['id'] ?? Str::uuid());
        $role->code = (string) ($attributes['code'] ?? 'role-'.Str::lower(Str::random(8)));
        $role->name = (string) ($attributes['name'] ?? 'Role');
        $role->description = $attributes['description'] ?? null;
        $role->status = (string) ($attributes['status'] ?? 'active');
        $role->is_system = (bool) ($attributes['is_system'] ?? false);
        $role->is_assignable = (bool) ($attributes['is_assignable'] ?? true);
        $role->metadata = $attributes['metadata'] ?? [];
        $role->save();

        return $role;
    }

    private function createPermission(array $attributes = []): IamPermissions
    {
        $code = (string) ($attributes['code'] ?? 'permission-'.Str::lower(Str::random(8)));
        $segments = array_values(array_filter(explode('.', $code), static fn (string $segment): bool => $segment !== ''));
        $permission = new IamPermissions;
        $permission->id = (string) ($attributes['id'] ?? Str::uuid());
        $permission->code = $code;
        $permission->name = (string) ($attributes['name'] ?? 'Permission');
        $permission->description = $attributes['description'] ?? null;
        $permission->module = (string) ($attributes['module'] ?? ($segments[0] ?? 'iam'));
        $permission->category = (string) ($attributes['category'] ?? ($segments[1] ?? 'management'));
        $permission->status = (string) ($attributes['status'] ?? 'active');
        $permission->is_system = (bool) ($attributes['is_system'] ?? false);
        $permission->is_assignable = (bool) ($attributes['is_assignable'] ?? true);
        $permission->metadata = $attributes['metadata'] ?? [];
        $permission->save();

        $this->ensureRoutePermissionExists($code, 'TEST', '__tests__/permissions/'.str_replace('.', '/', $code), (string) $permission->id);

        return $permission;
    }

    private function grantRoutePermission(IamUsers $actor, string $permissionCode, string $method, string $uriPattern): void
    {
        $permission = IamPermissions::query()->where('code', $permissionCode)->first();

        if (! $permission instanceof IamPermissions) {
            $permission = $this->createPermission([
                'code' => $permissionCode,
                'name' => Str::headline(str_replace('.', ' ', $permissionCode)),
            ]);
        }

        $this->ensureRoutePermissionExists($permissionCode, $method, $uriPattern, (string) $permission->id);

        $role = $this->createRole([
            'code' => 'role-'.Str::lower(Str::random(8)),
            'name' => 'Route Permission Role',
        ]);

        $this->attachPermissionToRole($role, $permission);
        $this->attachRoleToUser($role, $actor);
    }

    private function ensureRoutePermissionExists(string $permissionCode, string $method, string $uriPattern, ?string $permissionId = null): void
    {
        $routePermission = IamRoutesPermissions::query()
            ->where('method', strtoupper($method))
            ->where('uri_pattern', $uriPattern)
            ->first();

        if ($routePermission !== null) {
            $routePermission->permission_id = $permissionId ?? $routePermission->permission_id;
            $routePermission->save();

            return;
        }

        $routePermission = new IamRoutesPermissions;
        $routePermission->method = strtoupper($method);
        $routePermission->uri_pattern = $uriPattern;
        $routePermission->permission_id = $permissionId;
        $routePermission->save();
    }

    private function attachRoleToUser(IamRoles $role, IamUsers $user): void
    {
        $userRole = new IamUserRoles;
        $userRole->user_id = (string) $user->id;
        $userRole->role_id = (string) $role->id;
        $userRole->save();
    }

    private function attachPermissionToRole(IamRoles $role, IamPermissions $permission): void
    {
        $rolePermission = new IamRolePermissions;
        $rolePermission->role_id = (string) $role->id;
        $rolePermission->permission_id = (string) $permission->id;
        $rolePermission->save();
    }
}
