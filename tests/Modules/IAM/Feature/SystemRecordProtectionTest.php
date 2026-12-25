<?php

namespace Tests\Modules\IAM\Feature;

use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Support\Str;

final class SystemRecordProtectionTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            ['PUT', 'api/iam/roles/{roleId}'],
            ['DELETE', 'api/iam/roles/{roleId}'],
            ['PUT', 'api/iam/permissions/{permissionId}'],
            ['DELETE', 'api/iam/permissions/{permissionId}'],
            ['POST', 'api/iam/users/{userId}/deactivate'],
            ['DELETE', 'api/iam/users/{userId}'],
            ['POST', 'api/iam/users/{userId}/roles'],
        ] as [$method, $uri]) {
            if (! $this->routeExists($method, $uri)) {
                $this->markTestSkipped(sprintf('Route %s %s is not registered yet.', $method, $uri));
            }
        }
    }

    public function test_system_role_cannot_be_updated(): void
    {
        $this->disablePermissionMiddleware();

        $actor = $this->createUser([
            'username' => 'role-actor',
            'email' => 'role-actor@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'system-role',
            'name' => 'System Role',
            'is_system' => true,
        ]);

        $response = $this->actingAs($actor, 'api')->putJson("/api/iam/roles/{$role->id}", [
            'name' => 'Renamed System Role',
        ]);

        $response->assertForbidden();
    }

    public function test_system_role_cannot_be_deleted(): void
    {
        $this->disablePermissionMiddleware();

        $actor = $this->createUser([
            'username' => 'role-delete-actor',
            'email' => 'role-delete-actor@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'system-role-delete',
            'name' => 'System Role Delete',
            'is_system' => true,
        ]);

        $response = $this->actingAs($actor, 'api')->deleteJson("/api/iam/roles/{$role->id}");

        $response->assertForbidden();
    }

    public function test_super_admin_role_can_update_a_system_role(): void
    {
        $this->disablePermissionMiddleware();

        $actor = $this->createUser([
            'username' => 'super-admin-role-actor',
            'email' => 'super-admin-role-actor@example.test',
        ]);
        $superAdminRole = $this->createRole([
            'code' => 'super_admin',
            'name' => 'Super Admin',
            'is_system' => true,
        ]);
        $targetRole = $this->createRole([
            'code' => 'system-role-editable-by-super-admin',
            'name' => 'System Role Before Update',
            'is_system' => true,
        ]);

        $assignment = new IamUserRoles;
        $assignment->user_id = $actor->id;
        $assignment->role_id = $superAdminRole->id;
        $assignment->save();

        $this->actingAs($actor, 'api')
            ->putJson("/api/iam/roles/{$targetRole->id}", [
                'name' => 'System Role Updated By Super Admin',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'System Role Updated By Super Admin');

        self::assertSame(
            'System Role Updated By Super Admin',
            $targetRole->fresh()?->name,
        );
    }

    public function test_system_permission_cannot_be_updated_or_deleted(): void
    {
        $this->disablePermissionMiddleware();

        $actor = $this->createUser([
            'username' => 'permission-actor',
            'email' => 'permission-actor@example.test',
        ]);
        $permission = $this->createPermission([
            'code' => 'iam.system.permission.'.Str::lower(Str::random(6)),
            'name' => 'System Permission',
            'is_system' => true,
        ]);

        $this->actingAs($actor, 'api')
            ->putJson("/api/iam/permissions/{$permission->id}", [
                'name' => 'Renamed Permission',
            ])
            ->assertForbidden();

        $this->actingAs($actor, 'api')
            ->deleteJson("/api/iam/permissions/{$permission->id}")
            ->assertForbidden();
    }

    public function test_system_user_cannot_be_deactivated_or_deleted(): void
    {
        $this->disablePermissionMiddleware();

        $actor = $this->createUser([
            'username' => 'system-user-actor',
            'email' => 'system-user-actor@example.test',
        ]);
        $systemUser = $this->createUser([
            'username' => 'system-user',
            'email' => 'system-user@example.test',
            'is_system' => true,
        ]);

        $this->actingAs($actor, 'api')
            ->postJson("/api/iam/users/{$systemUser->id}/deactivate")
            ->assertForbidden();

        $this->actingAs($actor, 'api')
            ->deleteJson("/api/iam/users/{$systemUser->id}")
            ->assertForbidden();
    }

    public function test_non_assignable_role_cannot_be_assigned_to_user(): void
    {
        $this->disablePermissionMiddleware();

        $actor = $this->createUser([
            'username' => 'assign-actor',
            'email' => 'assign-actor@example.test',
        ]);
        $user = $this->createUser([
            'username' => 'assign-target',
            'email' => 'assign-target@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'non-assignable-role',
            'name' => 'Non Assignable Role',
            'is_assignable' => false,
        ]);

        $response = $this->actingAs($actor, 'api')->postJson("/api/iam/users/{$user->id}/roles", [
            'role_id' => $role->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'This role is not assignable.')
            ->assertJsonPath('code', 'ROLE_NOT_ASSIGNABLE');
    }

    public function test_assignable_role_can_be_replaced_for_a_user(): void
    {
        $this->disablePermissionMiddleware();

        $actor = $this->createUser([
            'username' => 'assignable-role-actor',
            'email' => 'assignable-role-actor@example.test',
        ]);
        $user = $this->createUser([
            'username' => 'assignable-role-target',
            'email' => 'assignable-role-target@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'assignable-role',
            'name' => 'Assignable Role',
            'is_assignable' => true,
        ]);

        $this->actingAs($actor, 'api')->putJson("/api/iam/users/{$user->id}/roles", [
            'role_ids' => [$role->id],
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.roles.0.id', $role->id);
    }

    public function test_locked_role_cannot_be_updated_or_deleted(): void
    {
        $this->disablePermissionMiddleware();

        $actor = $this->createUser([
            'username' => 'locked-role-actor',
            'email' => 'locked-role-actor@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'locked-role',
            'name' => 'Locked Role',
            'is_lock' => true,
        ]);

        $this->actingAs($actor, 'api')->putJson("/api/iam/roles/{$role->id}", [
            'name' => 'Changed Role',
        ])->assertForbidden();

        $this->actingAs($actor, 'api')->deleteJson("/api/iam/roles/{$role->id}")
            ->assertForbidden();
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
        $role->is_lock = (bool) ($attributes['is_lock'] ?? false);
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
        $permission->module = $attributes['module'] ?? ($segments[0] ?? 'iam');
        $permission->category = $attributes['category'] ?? ($segments[1] ?? 'test');
        $permission->status = (string) ($attributes['status'] ?? 'active');
        $permission->is_system = (bool) ($attributes['is_system'] ?? false);
        $permission->is_assignable = (bool) ($attributes['is_assignable'] ?? true);
        $permission->metadata = $attributes['metadata'] ?? [];
        $permission->save();

        $routePermission = new IamRoutesPermissions;
        $routePermission->permission_id = $permission->getKey();
        $routePermission->permission_code = $code;
        $routePermission->method = 'TEST';
        $routePermission->uri_pattern = '__tests__/permissions/'.str_replace('.', '/', $code);
        $routePermission->save();

        return $permission;
    }

    private function routeExists(string $method, string $uri): bool
    {
        foreach (app('router')->getRoutes()->getRoutes() as $route) {
            if ($route->uri() !== $uri) {
                continue;
            }

            if (in_array($method, $route->methods(), true)) {
                return true;
            }
        }

        return false;
    }
}
