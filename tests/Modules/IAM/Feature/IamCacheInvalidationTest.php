<?php

namespace Tests\Modules\IAM\Feature;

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

final class IamCacheInvalidationTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->routeExists('PUT', 'api/iam/roles/{roleId}/permissions')) {
            $this->markTestSkipped('Role permission mutation route is not registered yet.');
        }

        Cache::swap(new CacheRepository(new ArrayStore));
    }

    public function test_replace_role_permissions_invalidates_all_users_bound_to_role(): void
    {
        $actor = $this->createUser([
            'username' => 'cache-role-permission-actor',
            'email' => 'cache-role-permission-actor@example.test',
        ]);
        $memberA = $this->createUser([
            'username' => 'cache-role-member-a',
            'email' => 'cache-role-member-a@example.test',
        ]);
        $memberB = $this->createUser([
            'username' => 'cache-role-member-b',
            'email' => 'cache-role-member-b@example.test',
        ]);
        $outsider = $this->createUser([
            'username' => 'cache-role-outsider',
            'email' => 'cache-role-outsider@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'cache_role_target',
            'name' => 'Cache Role Target',
        ]);
        $beforePermission = $this->createPermission([
            'code' => 'iam.cache.before',
            'name' => 'Cache Before',
        ]);
        $afterPermission = $this->createPermission([
            'code' => 'iam.cache.after',
            'name' => 'Cache After',
        ]);

        $this->attachRoleToUser($role, $memberA);
        $this->attachRoleToUser($role, $memberB);
        $this->attachPermissionToRole($role, $beforePermission);
        $this->grantRoutePermission($actor, 'iam.role.permissions.replace', 'PUT', 'api/iam/roles/{roleId}/permissions');

        $cache = app(IamCacheService::class);
        $cache->rememberUserLoginSnapshot((string) $memberA->uid, fn (): array => ['uid' => (string) $memberA->uid, 'summary' => []]);
        $cache->rememberUserLoginSnapshot((string) $memberB->uid, fn (): array => ['uid' => (string) $memberB->uid, 'summary' => []]);
        $cache->rememberUserLoginSnapshot((string) $outsider->uid, fn (): array => ['uid' => (string) $outsider->uid, 'summary' => []]);

        $this->actingAs($actor, 'api')->putJson("/api/iam/roles/{$role->id}/permissions", [
            'permission_ids' => [(string) $afterPermission->id],
        ])->assertOk();

        self::assertFalse(Cache::has($cache->userLoginCacheKey((string) $memberA->uid)));
        self::assertFalse(Cache::has($cache->userLoginCacheKey((string) $memberB->uid)));
        self::assertTrue(Cache::has($cache->userLoginCacheKey((string) $outsider->uid)));
    }

    public function test_replace_role_permissions_accepts_empty_array_to_revoke_every_permission(): void
    {
        $actor = $this->createUser([
            'username' => 'empty-role-permission-actor',
            'email' => 'empty-role-permission-actor@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'empty_role_permission_target',
            'name' => 'Empty Role Permission Target',
        ]);
        $permission = $this->createPermission([
            'code' => 'iam.cache.empty_permissions',
            'name' => 'Empty Role Permissions',
        ]);

        $this->attachPermissionToRole($role, $permission);
        $this->grantRoutePermission($actor, 'iam.role.permissions.replace', 'PUT', 'api/iam/roles/{roleId}/permissions');

        $this->actingAs($actor, 'api')
            ->putJson("/api/iam/roles/{$role->id}/permissions", [
                'permission_ids' => [],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        self::assertFalse(
            IamRolePermissions::query()->where('id_iam_roles', $role->id)->exists()
        );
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
        if (array_key_exists('id', $attributes) && is_numeric((string) $attributes['id'])) {
            $role->id = (int) $attributes['id'];
        }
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
        if (array_key_exists('id', $attributes) && is_numeric((string) $attributes['id'])) {
            $permission->id = (int) $attributes['id'];
        }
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
