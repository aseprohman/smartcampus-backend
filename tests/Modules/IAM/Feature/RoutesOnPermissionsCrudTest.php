<?php

namespace Tests\Modules\IAM\Feature;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Str;

final class RoutesOnPermissionsCrudTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            ['GET', 'api/iam/routes-on-permissions'],
            ['POST', 'api/iam/routes-on-permissions'],
            ['DELETE', 'api/iam/routes-on-permissions/{routesPermissionId}'],
        ] as [$method, $uri]) {
            if (! $this->routeExists($method, $uri)) {
                $this->markTestSkipped(sprintf('Route %s %s is not registered yet.', $method, $uri));
            }
        }
    }

    public function test_index_routes_on_permissions_requires_permission(): void
    {
        $actor = $this->createUser([
            'username' => 'routes-on-permissions-index-no-access',
            'email' => 'routes-on-permissions-index-no-access@example.test',
        ]);

        $this->ensureRoutePermissionExists(
            'iam.routes_on_permissions.index',
            'GET',
            'api/iam/routes-on-permissions'
        );

        $this->actingAs($actor, 'api')
            ->getJson('/api/iam/routes-on-permissions')
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::FORBIDDEN->value);
    }

    public function test_index_routes_on_permissions_returns_paginated_rows_for_authorized_actor(): void
    {
        $actor = $this->createUser([
            'username' => 'routes-on-permissions-index-actor',
            'email' => 'routes-on-permissions-index-actor@example.test',
        ]);

        $permissionCode = 'iam.routes_on_permissions.list.'.Str::lower(Str::random(6));
        $routePermission = $this->createRoutePermissionRow([
            'permission_code' => $permissionCode,
            'method' => 'GET',
            'uri_pattern' => '__tests__/routes-on-permissions/index-'.Str::lower(Str::random(8)),
        ]);

        $this->grantRoutePermission(
            $actor,
            'iam.routes_on_permissions.index',
            'GET',
            'api/iam/routes-on-permissions'
        );

        $this->actingAs($actor, 'api')
            ->getJson('/api/iam/routes-on-permissions?search=routes-on-permissions')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', (int) $routePermission->id)
            ->assertJsonPath('data.0.permission_code', $permissionCode)
            ->assertJsonPath('data.0.permission_name', $routePermission->permission->name)
            ->assertJsonPath('data.0.method', 'GET')
            ->assertJsonPath('data.0.uri_pattern', $routePermission->uri_pattern);
    }

    public function test_store_routes_on_permissions_rejects_invalid_payload(): void
    {
        $actor = $this->createUser([
            'username' => 'routes-on-permissions-store-validator',
            'email' => 'routes-on-permissions-store-validator@example.test',
        ]);

        $this->grantRoutePermission(
            $actor,
            'iam.routes_on_permissions.store',
            'POST',
            'api/iam/routes-on-permissions'
        );

        $this->actingAs($actor, 'api')
            ->postJson('/api/iam/routes-on-permissions', [])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::VALIDATION_ERROR->value);
    }

    public function test_store_routes_on_permissions_creates_binding_for_authorized_actor(): void
    {
        $actor = $this->createUser([
            'username' => 'routes-on-permissions-store-actor',
            'email' => 'routes-on-permissions-store-actor@example.test',
        ]);
        $route = $this->createRoute([
            'method' => 'POST',
            'uri_pattern' => '__tests__/routes-on-permissions/store-'.Str::lower(Str::random(8)),
            'permission_code' => 'iam.routes_on_permissions.store_target',
        ]);
        $permission = $this->createPermission([
            'code' => 'iam.routes_on_permissions.store_target',
            'name' => 'Routes On Permissions Store Target',
        ]);

        $this->grantRoutePermission(
            $actor,
            'iam.routes_on_permissions.store',
            'POST',
            'api/iam/routes-on-permissions'
        );

        $this->actingAs($actor, 'api')
            ->postJson('/api/iam/routes-on-permissions', [
                'id_iam_routes' => $route->id,
                'id_iam_permissions' => $permission->id,
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id_iam_routes', (int) $route->id)
            ->assertJsonPath('data.id_iam_permissions', (int) $permission->id)
            ->assertJsonPath('data.method', 'POST')
            ->assertJsonPath('data.uri_pattern', $route->uri_pattern)
            ->assertJsonPath('data.permission_code', $permission->code)
            ->assertJsonPath('data.permission_name', $permission->name);

        self::assertTrue(
            IamRoutesPermissions::query()
                ->where('id_iam_routes', $route->id)
                ->where('id_iam_permissions', $permission->id)
                ->exists()
        );
    }

    public function test_delete_routes_on_permissions_removes_binding_for_authorized_actor(): void
    {
        $actor = $this->createUser([
            'username' => 'routes-on-permissions-delete-actor',
            'email' => 'routes-on-permissions-delete-actor@example.test',
        ]);
        $binding = $this->createRoutePermissionRow([
            'permission_code' => 'iam.routes_on_permissions.delete_target',
            'method' => 'DELETE',
            'uri_pattern' => '__tests__/routes-on-permissions/delete-'.Str::lower(Str::random(8)),
        ]);

        $this->grantRoutePermission(
            $actor,
            'iam.routes_on_permissions.delete',
            'DELETE',
            'api/iam/routes-on-permissions/{routesPermissionId}'
        );

        $this->actingAs($actor, 'api')
            ->deleteJson('/api/iam/routes-on-permissions/'.$binding->id)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', (int) $binding->id)
            ->assertJsonPath('data.method', 'DELETE')
            ->assertJsonPath('data.uri_pattern', $binding->uri_pattern)
            ->assertJsonPath('data.permission_name', $binding->permission->name);

        self::assertNull(IamRoutesPermissions::query()->find($binding->id));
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

    private function grantRoutePermission(IamUsers $actor, string $permissionCode, string $method, string $uriPattern): void
    {
        $permission = IamPermissions::query()->where('code', $permissionCode)->first() ?? $this->createPermission([
            'code' => $permissionCode,
            'name' => Str::headline(str_replace('.', ' ', $permissionCode)),
        ]);

        $this->ensureRoutePermissionExists($permissionCode, $method, $uriPattern, (string) $permission->id);
        $role = $this->createRole([
            'code' => 'role-'.Str::lower(Str::random(8)),
            'name' => 'Route Role',
        ]);

        $rolePermission = new IamRolePermissions;
        $rolePermission->role_id = (string) $role->id;
        $rolePermission->permission_id = (string) $permission->id;
        $rolePermission->save();

        $userRole = new IamUserRoles;
        $userRole->user_id = (string) $actor->id;
        $userRole->role_id = (string) $role->id;
        $userRole->save();
    }

    private function ensureRoutePermissionExists(string $permissionCode, string $method, string $uriPattern, ?string $permissionId = null): void
    {
        $permission = $permissionId !== null
            ? IamPermissions::query()->find($permissionId)
            : IamPermissions::query()->where('code', $permissionCode)->first();

        if (! $permission instanceof IamPermissions) {
            $permission = $this->createPermission([
                'code' => $permissionCode,
                'name' => Str::headline(str_replace('.', ' ', $permissionCode)),
            ]);
        }

        $route = IamRoutes::query()->updateOrCreate(
            [
                'method' => strtoupper($method),
                'uri_pattern' => $uriPattern,
            ],
            [
                'permission_code' => $permissionCode,
                'module' => explode('.', $permissionCode)[0] ?? 'iam',
                'route_name' => null,
                'is_protected' => true,
            ]
        );

        IamRoutesPermissions::query()->updateOrCreate(
            [
                'id_iam_routes' => $route->id,
            ],
            [
                'id_iam_permissions' => $permission->id,
            ]
        );
    }

    private function createRoutePermissionRow(array $attributes): IamRoutesPermissions
    {
        $permission = $this->createPermission([
            'code' => (string) ($attributes['permission_code'] ?? 'iam.routes_on_permissions.row'),
            'name' => (string) ($attributes['permission_name'] ?? 'Routes On Permissions Row'),
        ]);
        $route = $this->createRoute([
            'method' => (string) ($attributes['method'] ?? 'GET'),
            'uri_pattern' => (string) ($attributes['uri_pattern'] ?? '__tests__/routes-on-permissions/row'),
            'permission_code' => (string) ($attributes['permission_code'] ?? $permission->code),
        ]);
        $this->registerRouteRoutePermission(
            (string) ($attributes['method'] ?? 'GET'),
            (string) ($attributes['uri_pattern'] ?? '__tests__/routes-on-permissions/row'),
            (string) ($attributes['permission_code'] ?? $permission->code)
        );

        $routePermission = new IamRoutesPermissions;
        $routePermission->id_iam_routes = $route->id;
        $routePermission->id_iam_permissions = $permission->id;
        $routePermission->save();

        return $routePermission->refresh();
    }

    private function createPermission(array $attributes = []): IamPermissions
    {
        $permission = new IamPermissions;
        $permission->code = (string) ($attributes['code'] ?? 'iam.routes_on_permissions.'.Str::lower(Str::random(8)));
        $permission->name = (string) ($attributes['name'] ?? Str::headline(str_replace('.', ' ', $permission->code)));
        $permission->status = (string) ($attributes['status'] ?? 'active');
        $permission->is_system = (bool) ($attributes['is_system'] ?? false);
        $permission->is_assignable = (bool) ($attributes['is_assignable'] ?? true);
        $permission->metadata = $attributes['metadata'] ?? [];
        $permission->save();

        return $permission;
    }

    private function createRole(array $attributes = []): IamRoles
    {
        $role = new IamRoles;
        $role->code = (string) ($attributes['code'] ?? 'role-'.Str::lower(Str::random(8)));
        $role->name = (string) ($attributes['name'] ?? 'Role');
        $role->status = (string) ($attributes['status'] ?? 'active');
        $role->is_system = (bool) ($attributes['is_system'] ?? false);
        $role->is_assignable = (bool) ($attributes['is_assignable'] ?? true);
        $role->metadata = $attributes['metadata'] ?? [];
        $role->save();

        return $role;
    }

    private function createRoute(array $attributes = []): IamRoutes
    {
        return IamRoutes::query()->updateOrCreate(
            [
                'method' => strtoupper((string) ($attributes['method'] ?? 'GET')),
                'uri_pattern' => (string) ($attributes['uri_pattern'] ?? '__tests__/routes-on-permissions/route'),
            ],
            [
                'permission_code' => (string) ($attributes['permission_code'] ?? 'iam.routes_on_permissions.route'),
                'module' => (string) ($attributes['module'] ?? 'iam'),
                'route_name' => $attributes['route_name'] ?? null,
                'is_protected' => (bool) ($attributes['is_protected'] ?? true),
            ]
        );
    }

    private function registerRouteRoutePermission(string $method, string $uriPattern, string $permissionCode): void
    {
        $routeName = '__tests__.'.Str::slug($permissionCode, '.').'.'.Str::lower(Str::random(8));

        RouteFacade::middleware('api')
            ->match([strtoupper($method)], $uriPattern, static fn () => response()->json(['ok' => true]))
            ->name($routeName)
            ->middleware('permission:'.$permissionCode);
    }
}
