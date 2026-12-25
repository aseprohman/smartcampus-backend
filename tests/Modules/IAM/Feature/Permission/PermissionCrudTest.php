<?php

namespace Tests\Modules\IAM\Feature\Permission;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\System\Infrastructure\Eloquent\SystemFeatures;
use App\Modules\System\Infrastructure\Eloquent\SystemModules;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class PermissionCrudTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            ['GET', 'api/iam/permissions'],
            ['GET', 'api/iam/permissions/{permissionId}'],
            ['POST', 'api/iam/permissions'],
            ['PUT', 'api/iam/permissions/{permissionId}'],
            ['DELETE', 'api/iam/permissions/{permissionId}'],
        ] as [$method, $uri]) {
            if (! $this->routeExists($method, $uri)) {
                $this->markTestSkipped(sprintf('Route %s %s is not registered yet.', $method, $uri));
            }
        }
    }

    public function test_index_permission_returns_paginated_data_for_authorized_actor(): void
    {
        $actor = $this->createUser([
            'username' => 'permission-index-actor',
            'email' => 'permission-index-actor@example.test',
        ]);
        $visible = $this->createPermission([
            'name' => 'Permission Visible Alpha',
            'is_generated' => true,
        ]);
        $hidden = $this->createPermission([
            'name' => 'Permission Hidden Alpha',
        ]);

        $this->grantRoutePermission($actor, 'iam.permission.index', 'GET', 'api/iam/permissions');

        $response = $this->actingAs($actor, 'api')
            ->getJson('/api/iam/permissions?search=alpha&sort_by=name&sort_direction=asc')
            ->assertOk()
            ->assertJsonPath('success', true);

        $ids = array_map(
            static fn (array $item): int => (int) $item['id'],
            $response->json('data', [])
        );

        self::assertContains((int) $visible->id, $ids);
        self::assertNotContains((int) $hidden->id, $ids);
    }

    public function test_index_permission_supports_filtering_by_system_module_and_feature(): void
    {
        $actor = $this->createUser([
            'username' => 'permission-index-system-filter-actor',
            'email' => 'permission-index-system-filter-actor@example.test',
        ]);

        $module = $this->createSystemModule([
            'module' => 'IAM',
            'description' => 'IAM Module',
        ]);
        $feature = $this->createSystemFeature([
            'id_system_modules' => $module->id,
            'features_folder' => 'IAM.IAM',
            'description' => ['controllers' => ['PermissionController']],
        ]);

        $visible = $this->createPermission([
            'name' => 'Permission Visible System Filter',
            'is_generated' => true,
            'id_system_modules' => $module->id,
            'id_system_features' => $feature->id,
        ]);
        $hidden = $this->createPermission([
            'name' => 'Permission Hidden System Filter',
            'is_generated' => true,
        ]);

        $this->grantRoutePermission($actor, 'iam.permission.index', 'GET', 'api/iam/permissions');

        $response = $this->actingAs($actor, 'api')
            ->getJson('/api/iam/permissions?page=1&per_page=1000&sort_by=id&sort_order=desc&search_id_system_modules='.$module->id.'&search_id_system_features='.$feature->id)
            ->assertOk()
            ->assertJsonPath('success', true);

        $ids = array_map(
            static fn (array $item): int => (int) $item['id'],
            $response->json('data', [])
        );

        self::assertContains((int) $visible->id, $ids);
        self::assertNotContains((int) $hidden->id, $ids);
    }

    public function test_index_permission_requires_permission(): void
    {
        $actor = $this->createUser([
            'username' => 'permission-index-no-access',
            'email' => 'permission-index-no-access@example.test',
        ]);

        $this->ensureRoutePermissionExists('iam.permission.index', 'GET', 'api/iam/permissions');

        $this->actingAs($actor, 'api')
            ->getJson('/api/iam/permissions')
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::FORBIDDEN->value);
    }

    public function test_show_permission_returns_resource_for_authorized_actor(): void
    {
        $actor = $this->createUser([
            'username' => 'permission-show-actor',
            'email' => 'permission-show-actor@example.test',
        ]);
        $permission = $this->createPermission([
            'name' => 'Permission Show Detail',
            'is_generated' => true,
        ]);

        $this->grantRoutePermission($actor, 'iam.permission.show', 'GET', 'api/iam/permissions/{permissionId}');

        $this->actingAs($actor, 'api')
            ->getJson("/api/iam/permissions/{$permission->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', (int) $permission->id)
            ->assertJsonPath('data.name', 'Permission Show Detail');
    }

    public function test_show_permission_returns_not_found_when_permission_is_not_visible(): void
    {
        $actor = $this->createUser([
            'username' => 'permission-show-hidden',
            'email' => 'permission-show-hidden@example.test',
        ]);
        $permission = $this->createPermission([
            'name' => 'Permission Hidden Detail',
        ]);

        $this->grantRoutePermission($actor, 'iam.permission.show', 'GET', 'api/iam/permissions/{permissionId}');

        $this->actingAs($actor, 'api')
            ->getJson("/api/iam/permissions/{$permission->id}")
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    public function test_store_permission_requires_permission(): void
    {
        $actor = $this->createUser([
            'username' => 'permission-store-no-access',
            'email' => 'permission-store-no-access@example.test',
        ]);

        $this->ensureRoutePermissionExists('iam.permission.store', 'POST', 'api/iam/permissions');

        $this->actingAs($actor, 'api')
            ->postJson('/api/iam/permissions', [
                'name' => 'Unsupported Permission Group',
            ])
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::FORBIDDEN->value);
    }

    public function test_store_permission_rejects_invalid_payload(): void
    {
        $actor = $this->createUser([
            'username' => 'permission-store-validator',
            'email' => 'permission-store-validator@example.test',
        ]);

        $this->grantRoutePermission($actor, 'iam.permission.store', 'POST', 'api/iam/permissions');

        $this->actingAs($actor, 'api')
            ->postJson('/api/iam/permissions', [
                'status' => 'archived',
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::VALIDATION_ERROR->value);
    }

    public function test_store_permission_creates_manual_permission_group(): void
    {
        $actor = $this->createUser([
            'username' => 'permission-store-actor',
            'email' => 'permission-store-actor@example.test',
        ]);

        $this->grantRoutePermission($actor, 'iam.permission.store', 'POST', 'api/iam/permissions');

        $this->actingAs($actor, 'api')
            ->postJson('/api/iam/permissions', [
                'name' => 'Manual Permission Group',
                'module' => 'iam',
                'category' => 'management',
                'status' => 'active',
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Manual Permission Group')
            ->assertJsonPath('data.is_generated', false);

        $this->assertDatabaseHas('iam_permissions', [
            'name' => 'Manual Permission Group',
            'is_generated' => false,
            'deleted_at' => null,
        ]);
    }

    public function test_update_permission_persists_changes_and_actor_audit_columns(): void
    {
        $actorUid = '84051b95-af82-4bd3-aa4f-b617639f8740';
        $actor = $this->createUser([
            'uid' => $actorUid,
            'username' => 'permission-update-actor',
            'email' => 'permission-update-actor@example.test',
        ]);
        $permission = $this->createPermission([
            'name' => 'Permission Before Update',
            'description' => 'Before permission description',
            'is_generated' => true,
        ]);

        $this->grantRoutePermission($actor, 'iam.permission.update', 'PUT', 'api/iam/permissions/{permissionId}');

        $this->actingAs($actor, 'api')
            ->putJson("/api/iam/permissions/{$permission->id}", [
                'name' => 'Permission After Update',
                'description' => 'After permission description',
                'module' => 'IAM',
                'category' => 'MANAGEMENT',
                'status' => 'inactive',
                'is_assignable' => false,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Permission After Update')
            ->assertJsonPath('data.is_assignable', false)
            ->assertJsonPath('message', 'Permission updated successfully.');

        $updated = IamPermissions::query()->findOrFail($permission->id);

        self::assertSame('Permission After Update', $updated->name);
        self::assertSame('After permission description', $updated->description);
        self::assertSame('iam', strtolower((string) $updated->module));
        self::assertSame('management', strtolower((string) $updated->category));
        self::assertSame('inactive', $updated->status);
        self::assertFalse((bool) $updated->is_assignable);
        self::assertSame($actorUid, $updated->updated_by);
    }

    public function test_update_permission_rejects_invalid_status(): void
    {
        $actor = $this->createUser([
            'username' => 'permission-update-validator',
            'email' => 'permission-update-validator@example.test',
        ]);
        $permission = $this->createPermission([
            'name' => 'Permission Invalid Update',
            'is_generated' => true,
        ]);

        $this->grantRoutePermission($actor, 'iam.permission.update', 'PUT', 'api/iam/permissions/{permissionId}');

        $this->actingAs($actor, 'api')
            ->putJson("/api/iam/permissions/{$permission->id}", [
                'status' => 'archived',
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::VALIDATION_ERROR->value);
    }

    public function test_destroy_manual_permission_soft_deletes_after_authorization(): void
    {
        $actor = $this->createUser([
            'username' => 'permission-destroy-actor',
            'email' => 'permission-destroy-actor@example.test',
        ]);
        $permission = $this->createPermission([
            'name' => 'Permission Destroy Target',
            'is_generated' => false,
            'metadata' => ['source' => 'manual'],
        ]);

        $this->grantRoutePermission($actor, 'iam.permission.destroy', 'DELETE', 'api/iam/permissions/{permissionId}');

        $this->actingAs($actor, 'api')
            ->deleteJson("/api/iam/permissions/{$permission->id}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSoftDeleted('iam_permissions', ['id' => $permission->id]);
    }

    public function test_destroy_route_backed_permission_remains_protected(): void
    {
        $actor = $this->createUser([
            'username' => 'permission-destroy-protected-actor',
            'email' => 'permission-destroy-protected-actor@example.test',
        ]);
        $permission = $this->createPermission([
            'name' => 'Generated Permission Destroy Target',
            'is_generated' => true,
        ]);

        $this->grantRoutePermission($actor, 'iam.permission.destroy', 'DELETE', 'api/iam/permissions/{permissionId}');

        $this->actingAs($actor, 'api')
            ->deleteJson("/api/iam/permissions/{$permission->id}")
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::VALIDATION_ERROR->value)
            ->assertJsonPath('message', 'Route-backed permission groups cannot be deleted manually.');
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
        $permission->is_generated = (bool) ($attributes['is_generated'] ?? false);
        $permission->metadata = $attributes['metadata'] ?? [];
        if (array_key_exists('id_system_modules', $attributes)) {
            $permission->id_system_modules = $attributes['id_system_modules'];
        }

        if (array_key_exists('id_system_features', $attributes)) {
            $permission->id_system_features = $attributes['id_system_features'];
        }
        $permission->save();

        if (($attributes['with_route_binding'] ?? false) === true) {
            $this->ensureRoutePermissionExists(
                (string) ($attributes['route_permission_code'] ?? $code),
                (string) ($attributes['route_method'] ?? 'TEST'),
                (string) ($attributes['route_uri_pattern'] ?? '__tests__/permissions/'.str_replace('.', '/', $code)),
                (string) $permission->id
            );
        }

        return $permission;
    }

    private function grantRoutePermission(IamUsers $actor, string $permissionCode, string $method, string $uriPattern): void
    {
        $permission = IamPermissions::query()->where('code', $permissionCode)->first();

        if (! $permission instanceof IamPermissions) {
            $permission = $this->createPermission([
                'code' => $permissionCode,
                'name' => Str::headline(str_replace('.', ' ', $permissionCode)),
                'with_route_binding' => true,
                'route_permission_code' => $permissionCode,
                'route_method' => $method,
                'route_uri_pattern' => $uriPattern,
            ]);
        } else {
            $this->ensureRoutePermissionExists($permissionCode, $method, $uriPattern, (string) $permission->id);
        }

        $role = new IamRoles;
        $role->code = 'role-'.Str::lower(Str::random(8));
        $role->name = 'Permission Route Role';
        $role->status = 'active';
        $role->is_system = false;
        $role->is_assignable = true;
        $role->metadata = [];
        $role->save();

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
        $routePermission = IamRoutesPermissions::query()
            ->where('method', strtoupper($method))
            ->where('uri_pattern', $uriPattern)
            ->first();

        if ($routePermission !== null) {
            $routePermission->permission_id = $permissionId ?? $routePermission->permission_id;
            $routePermission->permission_code = $permissionCode;
            $routePermission->save();

            return;
        }

        $routePermission = new IamRoutesPermissions;
        $routePermission->method = strtoupper($method);
        $routePermission->uri_pattern = $uriPattern;
        $routePermission->permission_id = $permissionId;
        $routePermission->permission_code = $permissionCode;
        $routePermission->save();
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
