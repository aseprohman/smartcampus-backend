<?php

namespace Tests\Modules\IAM\Feature;

use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;

final class AccessManagementOverviewTest extends IamFeatureTestCase
{
    public function test_access_management_read_models_return_management_context(): void
    {
        $this->disablePermissionMiddleware();

        $actor = $this->createUser([
            'username' => 'access-management-actor',
            'email' => 'access-management-actor@example.test',
        ]);
        $managedUser = $this->createUser([
            'username' => 'access-management-user',
            'email' => 'access-management-user@example.test',
        ]);

        $role = IamRoles::query()->create([
            'code' => 'access_management_test_role',
            'name' => 'Access Management Test Role',
            'status' => 'active',
            'is_system' => false,
            'is_assignable' => true,
        ]);

        $permission = new IamPermissions;
        $permission->code = 'iam.access_management.test';
        $permission->name = 'IAM Access Management Test';
        $permission->module = 'IAM';
        $permission->category = 'Access Management';
        $permission->status = 'active';
        $permission->is_system = false;
        $permission->is_assignable = true;
        $permission->is_generated = false;
        $permission->save();

        $role->permissions()->attach($permission->id);
        $managedUser->roles()->attach($role->id);
        $managedUser->directPermissions()->attach($permission->id, ['is_allowed' => false]);

        $this->actingAs($actor, 'api')
            ->getJson('/api/iam/access-management/summary')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['users', 'roles', 'permissions', 'workspaces', 'consistency']]);

        $this->actingAs($actor, 'api')
            ->getJson("/api/iam/access-management/users/{$managedUser->id}")
            ->assertOk()
            ->assertJsonPath('data.user.id', (int) $managedUser->id)
            ->assertJsonPath('data.roles.0.id', (int) $role->id)
            ->assertJsonPath('data.direct_permissions.0.effect', 'deny')
            ->assertJsonPath('data.effective_permissions.0.allowed', false)
            ->assertJsonStructure(['data' => ['access_scopes', 'workspaces', 'consistency_issues']]);

        $this->actingAs($actor, 'api')
            ->getJson("/api/iam/access-management/roles/{$role->id}")
            ->assertOk()
            ->assertJsonPath('data.role.id', (int) $role->id)
            ->assertJsonPath('data.role.users_count', 1)
            ->assertJsonPath('data.permissions.0.id', (int) $permission->id)
            ->assertJsonStructure(['data' => ['workspaces', 'access_scope_rules', 'consistency_issues']]);

        $this->actingAs($actor, 'api')
            ->getJson("/api/iam/access-management/permissions/{$permission->id}")
            ->assertOk()
            ->assertJsonPath('data.permission.id', (int) $permission->id)
            ->assertJsonPath('data.usage_counts.roles', 1)
            ->assertJsonPath('data.usage_counts.users', 1)
            ->assertJsonPath('data.users.0.effect', 'deny')
            ->assertJsonStructure(['data' => ['routes', 'workspace_menus']]);
    }
}
