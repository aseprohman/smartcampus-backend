<?php

namespace Tests\Modules\IAM\Feature;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\System\Infrastructure\Eloquent\SystemFeatures;
use App\Modules\System\Infrastructure\Eloquent\SystemModules;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Str;

final class RolePermissionsCrudTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            ['GET', 'api/iam/role-permissions'],
            ['GET', 'api/iam/role-permissions/{rolePermissionId}'],
            ['POST', 'api/iam/role-permissions/bulk'],
            ['POST', 'api/iam/role-permissions'],
            ['PUT', 'api/iam/role-permissions/{rolePermissionId}'],
            ['DELETE', 'api/iam/role-permissions/{rolePermissionId}'],
        ] as [$method, $uri]) {
            if (! $this->routeExists($method, $uri)) {
                $this->markTestSkipped(sprintf('Route %s %s is not registered yet.', $method, $uri));
            }
        }
    }

    public function test_index_role_permissions_requires_permission(): void
    {
        $actor = $this->createUser([
            'username' => 'role-permissions-index-no-access',
            'email' => 'role-permissions-index-no-access@example.test',
        ]);

        $this->ensureRoutePermissionExists(
            'iam.role_permission.index',
            'GET',
            'api/iam/role-permissions'
        );

        $this->actingAs($actor, 'api')
            ->getJson('/api/iam/role-permissions')
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::FORBIDDEN->value);
    }

    public function test_index_role_permissions_returns_paginated_rows_for_authorized_actor(): void
    {
        $actor = $this->createUser([
            'username' => 'role-permissions-index-actor',
            'email' => 'role-permissions-index-actor@example.test',
        ]);
        $binding = $this->createRolePermissionRow([
            'role_code' => 'role-index-'.Str::lower(Str::random(6)),
            'role_name' => 'Role Index',
            'permission_code' => 'iam.role_permission.bound.'.Str::lower(Str::random(6)),
            'permission_name' => 'Role Permission Bound',
        ]);

        $systemModule = $this->createSystemModule([
            'module' => 'IAM',
            'description' => 'IAM Module',
        ]);
        $systemFeature = $this->createSystemFeature([
            'id_system_modules' => $systemModule->id,
            'features_folder' => 'IAM.IAM',
            'description' => ['controllers' => ['RolePermissionsController']],
        ]);
        $binding->permission->id_system_modules = $systemModule->id;
        $binding->permission->id_system_features = $systemFeature->id;
        $binding->permission->save();
        $binding->refresh()->load(['role', 'permission.systemModule', 'permission.systemFeature', 'permission.routePermissions']);

        $this->grantRoutePermission(
            $actor,
            'iam.role_permission.index',
            'GET',
            'api/iam/role-permissions'
        );

        $this->actingAs($actor, 'api')
            ->getJson('/api/iam/role-permissions?search=Role%20Index')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', (int) $binding->id)
            ->assertJsonPath('data.0.role_code', $binding->role->code)
            ->assertJsonPath('data.0.role_name', $binding->role->name)
            ->assertJsonPath('data.0.permission_code', $binding->permission->code)
            ->assertJsonPath('data.0.permission_name', $binding->permission->name)
            ->assertJsonPath('data.0.system_module.id', (int) $systemModule->id)
            ->assertJsonPath('data.0.system_module.module', $systemModule->module)
            ->assertJsonPath('data.0.system_feature.id', (int) $systemFeature->id)
            ->assertJsonPath('data.0.system_feature.features_folder', $systemFeature->features_folder);
    }

    public function test_index_role_permissions_can_filter_by_id_iam_roles(): void
    {
        $actor = $this->createUser([
            'username' => 'role-permissions-filter-actor',
            'email' => 'role-permissions-filter-actor@example.test',
        ]);

        $targetBinding = $this->createRolePermissionRow([
            'role_code' => 'role-filter-target-'.Str::lower(Str::random(6)),
            'role_name' => 'Role Filter Target',
            'permission_code' => 'iam.role_permission.filter_target.'.Str::lower(Str::random(6)),
            'permission_name' => 'Role Permission Filter Target',
        ]);
        $otherBinding = $this->createRolePermissionRow([
            'role_code' => 'role-filter-other-'.Str::lower(Str::random(6)),
            'role_name' => 'Role Filter Other',
            'permission_code' => 'iam.role_permission.filter_other.'.Str::lower(Str::random(6)),
            'permission_name' => 'Role Permission Filter Other',
        ]);

        $this->grantRoutePermission(
            $actor,
            'iam.role_permission.index',
            'GET',
            'api/iam/role-permissions'
        );

        $this->actingAs($actor, 'api')
            ->getJson('/api/iam/role-permissions?id_iam_roles='.$targetBinding->id_iam_roles)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (int) $targetBinding->id)
            ->assertJsonMissing(['id' => (int) $otherBinding->id]);
    }

    public function test_show_role_permissions_returns_row_for_authorized_actor(): void
    {
        $actor = $this->createUser([
            'username' => 'role-permissions-show-actor',
            'email' => 'role-permissions-show-actor@example.test',
        ]);
        $binding = $this->createRolePermissionRow([
            'permission_code' => 'iam.role_permission.show.'.Str::lower(Str::random(6)),
            'permission_name' => 'Role Permission Show',
        ]);

        $this->grantRoutePermission(
            $actor,
            'iam.role_permission.show',
            'GET',
            'api/iam/role-permissions/{rolePermissionId}'
        );

        $this->actingAs($actor, 'api')
            ->getJson('/api/iam/role-permissions/'.$binding->id)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', (int) $binding->id)
            ->assertJsonPath('data.permission_code', $binding->permission->code)
            ->assertJsonPath('data.permission_name', $binding->permission->name);
    }

    public function test_store_role_permissions_rejects_invalid_payload(): void
    {
        $actor = $this->createUser([
            'username' => 'role-permissions-store-validator',
            'email' => 'role-permissions-store-validator@example.test',
        ]);

        $this->grantRoutePermission(
            $actor,
            'iam.role_permission.store',
            'POST',
            'api/iam/role-permissions'
        );

        $this->actingAs($actor, 'api')
            ->postJson('/api/iam/role-permissions', [])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::VALIDATION_ERROR->value);
    }

    public function test_store_role_permissions_creates_binding_for_authorized_actor(): void
    {
        $actor = $this->createUser([
            'username' => 'role-permissions-store-actor',
            'email' => 'role-permissions-store-actor@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'role-store-'.Str::lower(Str::random(6)),
            'name' => 'Role Store',
        ]);
        $permission = $this->createPermission([
            'code' => 'iam.role_permission.store_target.'.Str::lower(Str::random(6)),
            'name' => 'Role Permission Store Target',
        ]);

        $this->grantRoutePermission(
            $actor,
            'iam.role_permission.store',
            'POST',
            'api/iam/role-permissions'
        );

        $this->actingAs($actor, 'api')
            ->postJson('/api/iam/role-permissions', [
                'id_iam_roles' => $role->id,
                'id_iam_permissions' => $permission->id,
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id_iam_roles', (int) $role->id)
            ->assertJsonPath('data.id_iam_permissions', (int) $permission->id)
            ->assertJsonPath('data.role_code', $role->code)
            ->assertJsonPath('data.permission_code', $permission->code)
            ->assertJsonPath('data.permission_name', $permission->name);

        self::assertTrue(
            IamRolePermissions::query()
                ->where('id_iam_roles', $role->id)
                ->where('id_iam_permissions', $permission->id)
                ->exists()
        );
    }

    public function test_bulk_role_permissions_creates_bindings_for_authorized_actor(): void
    {
        $actor = $this->createUser([
            'username' => 'role-permissions-bulk-actor',
            'email' => 'role-permissions-bulk-actor@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'role-bulk-'.Str::lower(Str::random(6)),
            'name' => 'Role Bulk',
        ]);
        $permissionA = $this->createPermission([
            'code' => 'iam.role_permission.bulk_a.'.Str::lower(Str::random(6)),
            'name' => 'Role Permission Bulk A',
        ]);
        $permissionB = $this->createPermission([
            'code' => 'iam.role_permission.bulk_b.'.Str::lower(Str::random(6)),
            'name' => 'Role Permission Bulk B',
        ]);

        $this->grantRoutePermission(
            $actor,
            'iam.role_permission.bulk',
            'POST',
            'api/iam/role-permissions/bulk'
        );

        $this->actingAs($actor, 'api')
            ->postJson('/api/iam/role-permissions/bulk', [
                'id_iam_roles' => $role->id,
                'id_iam_permissions' => [$permissionA->id, $permissionB->id],
                'rows' => [
                    [
                        'id_iam_roles' => $role->id,
                        'id_iam_permissions' => $permissionA->id,
                    ],
                    [
                        'id_iam_roles' => $role->id,
                        'id_iam_permissions' => $permissionB->id,
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id_iam_roles', (int) $role->id);

        self::assertTrue(
            IamRolePermissions::query()
                ->where('id_iam_roles', $role->id)
                ->where('id_iam_permissions', $permissionA->id)
                ->exists()
        );
        self::assertTrue(
            IamRolePermissions::query()
                ->where('id_iam_roles', $role->id)
                ->where('id_iam_permissions', $permissionB->id)
                ->exists()
        );
    }

    public function test_update_role_permissions_updates_binding_for_authorized_actor(): void
    {
        $actor = $this->createUser([
            'username' => 'role-permissions-update-actor',
            'email' => 'role-permissions-update-actor@example.test',
        ]);
        $binding = $this->createRolePermissionRow();
        $targetRole = $this->createRole([
            'code' => 'role-update-'.Str::lower(Str::random(6)),
            'name' => 'Role Update',
        ]);
        $targetPermission = $this->createPermission([
            'code' => 'iam.role_permission.update_target.'.Str::lower(Str::random(6)),
            'name' => 'Role Permission Update Target',
        ]);

        $this->grantRoutePermission(
            $actor,
            'iam.role_permission.update',
            'PUT',
            'api/iam/role-permissions/{rolePermissionId}'
        );

        $this->actingAs($actor, 'api')
            ->putJson('/api/iam/role-permissions/'.$binding->id, [
                'id_iam_roles' => $targetRole->id,
                'id_iam_permissions' => $targetPermission->id,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', (int) $binding->id)
            ->assertJsonPath('data.id_iam_roles', (int) $targetRole->id)
            ->assertJsonPath('data.id_iam_permissions', (int) $targetPermission->id)
            ->assertJsonPath('data.role_code', $targetRole->code)
            ->assertJsonPath('data.permission_code', $targetPermission->code);

        $binding->refresh();

        self::assertSame((int) $targetRole->id, (int) $binding->id_iam_roles);
        self::assertSame((int) $targetPermission->id, (int) $binding->id_iam_permissions);
    }

    public function test_destroy_role_permissions_removes_binding_for_authorized_actor(): void
    {
        $actor = $this->createUser([
            'username' => 'role-permissions-destroy-actor',
            'email' => 'role-permissions-destroy-actor@example.test',
        ]);
        $binding = $this->createRolePermissionRow([
            'permission_code' => 'iam.role_permission.destroy.'.Str::lower(Str::random(6)),
            'permission_name' => 'Role Permission Destroy',
        ]);

        $this->grantRoutePermission(
            $actor,
            'iam.role_permission.destroy',
            'DELETE',
            'api/iam/role-permissions/{rolePermissionId}'
        );

        $this->actingAs($actor, 'api')
            ->deleteJson('/api/iam/role-permissions/'.$binding->id)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', (int) $binding->id)
            ->assertJsonPath('data.permission_code', $binding->permission->code);

        self::assertNull(IamRolePermissions::query()->find($binding->id));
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

        app(IamCacheService::class)->invalidateRoutePermissions($permissionCode);
    }

    private function createRolePermissionRow(array $attributes = []): IamRolePermissions
    {
        $role = $this->createRole([
            'code' => (string) ($attributes['role_code'] ?? 'role-'.Str::lower(Str::random(8))),
            'name' => (string) ($attributes['role_name'] ?? 'Role Permission Role'),
        ]);
        $permission = $this->createPermission([
            'code' => (string) ($attributes['permission_code'] ?? 'iam.role_permission.'.Str::lower(Str::random(8))),
            'name' => (string) ($attributes['permission_name'] ?? 'Role Permission'),
        ]);

        $binding = new IamRolePermissions;
        $binding->id_iam_roles = $role->id;
        $binding->id_iam_permissions = $permission->id;
        $binding->save();

        return $binding->refresh()->load(['role', 'permission.routePermissions']);
    }

    private function createPermission(array $attributes = []): IamPermissions
    {
        $permission = new IamPermissions;
        $permission->code = (string) ($attributes['code'] ?? 'iam.role_permission.'.Str::lower(Str::random(8)));
        $permission->name = (string) ($attributes['name'] ?? Str::headline(str_replace('.', ' ', $permission->code)));
        $permission->status = (string) ($attributes['status'] ?? 'active');
        $permission->is_system = (bool) ($attributes['is_system'] ?? false);
        $permission->is_assignable = (bool) ($attributes['is_assignable'] ?? true);
        $permission->metadata = $attributes['metadata'] ?? [];
        if (array_key_exists('id_system_modules', $attributes)) {
            $permission->id_system_modules = $attributes['id_system_modules'];
        }

        if (array_key_exists('id_system_features', $attributes)) {
            $permission->id_system_features = $attributes['id_system_features'];
        }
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

    private function createSystemModule(array $attributes = []): SystemModules
    {
        return SystemModules::query()->updateOrCreate(
            [
                'module' => (string) ($attributes['module'] ?? 'IAM'),
            ],
            [
                'description' => $attributes['description'] ?? null,
                'is_active' => (bool) ($attributes['is_active'] ?? true),
                'namespace' => $attributes['namespace'] ?? null,
            ]
        );
    }

    private function createSystemFeature(array $attributes = []): SystemFeatures
    {
        $moduleId = (int) ($attributes['id_system_modules'] ?? $this->createSystemModule()->id);

        return SystemFeatures::query()->updateOrCreate(
            [
                'id_system_modules' => $moduleId,
                'features_folder' => (string) ($attributes['features_folder'] ?? 'IAM.IAM'),
            ],
            [
                'description' => $attributes['description'] ?? null,
                'is_active' => (bool) ($attributes['is_active'] ?? true),
                'namespace' => $attributes['namespace'] ?? null,
            ]
        );
    }
}
