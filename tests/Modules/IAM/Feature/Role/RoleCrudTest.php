<?php

namespace Tests\Modules\IAM\Feature\Role;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class RoleCrudTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            ['GET', 'api/iam/roles'],
            ['GET', 'api/iam/roles/{roleId}'],
            ['POST', 'api/iam/roles'],
            ['PUT', 'api/iam/roles/{roleId}'],
            ['DELETE', 'api/iam/roles/{roleId}'],
        ] as [$method, $uri]) {
            if (! $this->routeExists($method, $uri)) {
                $this->markTestSkipped(sprintf('Route %s %s is not registered yet.', $method, $uri));
            }
        }
    }

    public function test_index_role_returns_paginated_data_for_authorized_actor(): void
    {
        $actor = $this->createUser([
            'username' => 'role-index-actor',
            'email' => 'role-index-actor@example.test',
        ]);
        $this->createRole([
            'code' => 'role-index-a',
            'name' => 'Role Index A',
        ]);
        $this->createRole([
            'code' => 'role-index-b',
            'name' => 'Role Index B',
        ]);

        $this->grantRoutePermission($actor, 'iam.role.index', 'GET', 'api/iam/roles');

        $this->actingAs($actor, 'api')
            ->getJson('/api/iam/roles?search=role+index&sort_by=code&sort_direction=asc')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.code', 'role-index-a');
    }

    public function test_show_role_returns_not_found_when_role_does_not_exist(): void
    {
        $actor = $this->createUser([
            'username' => 'role-show-actor',
            'email' => 'role-show-actor@example.test',
        ]);

        $this->grantRoutePermission($actor, 'iam.role.show', 'GET', 'api/iam/roles/{roleId}');

        $this->actingAs($actor, 'api')
            ->getJson('/api/iam/roles/999999')
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    public function test_show_role_returns_resource_for_authorized_actor(): void
    {
        $actor = $this->createUser([
            'username' => 'role-show-detail-actor',
            'email' => 'role-show-detail-actor@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'role-show-detail',
            'name' => 'Role Show Detail',
        ]);

        $this->grantRoutePermission($actor, 'iam.role.show', 'GET', 'api/iam/roles/{roleId}');

        $this->actingAs($actor, 'api')
            ->getJson("/api/iam/roles/{$role->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', (int) $role->id)
            ->assertJsonPath('data.code', 'role-show-detail');
    }

    public function test_store_role_requires_permission(): void
    {
        $actor = $this->createUser([
            'username' => 'role-store-no-access',
            'email' => 'role-store-no-access@example.test',
        ]);
        $this->ensureRoutePermissionExists('iam.role.store', 'POST', 'api/iam/roles');

        $this->actingAs($actor, 'api')
            ->postJson('/api/iam/roles', [
                'code' => 'role-store-no-access',
                'name' => 'Role Store No Access',
            ])
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::FORBIDDEN->value);
    }

    public function test_store_role_rejects_invalid_payload(): void
    {
        $actor = $this->createUser([
            'username' => 'role-store-validator',
            'email' => 'role-store-validator@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.role.store', 'POST', 'api/iam/roles');

        $this->actingAs($actor, 'api')
            ->postJson('/api/iam/roles', [
                'name' => 'Role Without Code',
                'is_system' => true,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::VALIDATION_ERROR->value);
    }

    public function test_update_role_rejects_invalid_status(): void
    {
        $actor = $this->createUser([
            'username' => 'role-update-validator',
            'email' => 'role-update-validator@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'role-update-invalid',
            'name' => 'Role Update Invalid',
        ]);

        $this->grantRoutePermission($actor, 'iam.role.update', 'PUT', 'api/iam/roles/{roleId}');

        $this->actingAs($actor, 'api')
            ->putJson("/api/iam/roles/{$role->id}", [
                'status' => 'archived',
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::VALIDATION_ERROR->value);
    }

    public function test_update_role_persists_is_system_flag_on_role(): void
    {
        $actor = $this->createUser([
            'username' => 'role-update-system-actor',
            'email' => 'role-update-system-actor@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'role-update-system-target',
            'name' => 'Role Update System Target',
            'is_system' => false,
        ]);

        $this->grantRoutePermission($actor, 'iam.role.update', 'PUT', 'api/iam/roles/{roleId}');

        $this->actingAs($actor, 'api')
            ->putJson("/api/iam/roles/{$role->id}", [
                'is_system' => true,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $updated = IamRoles::query()->findOrFail($role->id);

        self::assertTrue((bool) $updated->is_system);
    }

    public function test_destroy_role_soft_deletes_role_for_authorized_actor(): void
    {
        $actor = $this->createUser([
            'username' => 'role-destroy-actor',
            'email' => 'role-destroy-actor@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'role-destroy-target',
            'name' => 'Role Destroy Target',
        ]);

        $this->grantRoutePermission($actor, 'iam.role.destroy', 'DELETE', 'api/iam/roles/{roleId}');

        $this->actingAs($actor, 'api')
            ->deleteJson("/api/iam/roles/{$role->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.deleted_at', fn ($value) => $value !== null);

        $deleted = IamRoles::query()->withTrashed()->findOrFail($role->id);

        self::assertNotNull($deleted->deleted_at);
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

    private function grantRoutePermission(IamUsers $actor, string $permissionCode, string $method, string $uriPattern): void
    {
        $permission = $this->ensurePermissionExists($permissionCode);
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
            ? IamPermissions::query()->findOrFail($permissionId)
            : $this->ensurePermissionExists($permissionCode);

        $existing = IamRoutesPermissions::query()
            ->where('method', strtoupper($method))
            ->where('uri_pattern', $uriPattern)
            ->first();

        if ($existing !== null) {
            $existing->permission_id = (string) $permission->id;
            $existing->save();

            return;
        }

        $routePermission = new IamRoutesPermissions;
        $routePermission->method = strtoupper($method);
        $routePermission->uri_pattern = $uriPattern;
        $routePermission->permission_id = (string) $permission->id;
        $routePermission->save();
    }

    private function ensurePermissionExists(string $code): IamPermissions
    {
        $permission = IamPermissions::query()->where('code', $code)->first();

        if ($permission instanceof IamPermissions) {
            return $permission;
        }

        $permission = new IamPermissions;
        $permission->code = $code;
        $permission->name = Str::headline(str_replace('.', ' ', $code));
        $permission->module = explode('.', $code)[0] ?? 'iam';
        $permission->category = explode('.', $code)[1] ?? 'management';
        $permission->status = 'active';
        $permission->is_system = false;
        $permission->is_assignable = true;
        $permission->save();

        return $permission;
    }
}
