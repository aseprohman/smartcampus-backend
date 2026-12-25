<?php

namespace Tests\Modules\IAM\Feature\User;

use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class UserSystemRoleLifecycleTest extends IamFeatureTestCase
{
    public function test_create_user_allows_assignable_system_role(): void
    {
        $this->disablePermissionMiddleware();

        $actor = $this->createUser([
            'username' => 'create-system-role-actor',
            'email' => 'create-system-role-actor@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'system-role-create',
            'name' => 'System Role Create',
            'is_system' => true,
            'is_assignable' => true,
        ]);

        $this->actingAs($actor, 'api')->postJson('/api/iam/users', [
            'username' => 'created-with-system-role',
            'email' => 'created-with-system-role@example.test',
            'password' => 'StrongPass123!456',
            'role_ids' => [$role->id],
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.username', 'created-with-system-role')
            ->assertJsonPath('data.roles.0.id', $role->id);
    }

    public function test_assign_user_role_allows_assignable_system_role(): void
    {
        $this->disablePermissionMiddleware();

        $actor = $this->createUser([
            'username' => 'assign-system-role-actor',
            'email' => 'assign-system-role-actor@example.test',
        ]);
        $user = $this->createUser([
            'username' => 'assign-system-role-target',
            'email' => 'assign-system-role-target@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'assign-system-role',
            'name' => 'Assign System Role',
            'is_system' => true,
            'is_assignable' => true,
        ]);

        $this->actingAs($actor, 'api')->postJson("/api/iam/users/{$user->id}/roles", [
            'role_id' => $role->id,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.roles.0.id', $role->id);
    }

    public function test_replace_user_roles_allows_assignable_system_role(): void
    {
        $this->disablePermissionMiddleware();

        $actor = $this->createUser([
            'username' => 'replace-system-role-actor',
            'email' => 'replace-system-role-actor@example.test',
        ]);
        $user = $this->createUser([
            'username' => 'replace-system-role-target',
            'email' => 'replace-system-role-target@example.test',
        ]);
        $oldRole = $this->createRole([
            'code' => 'replace-old-role',
            'name' => 'Replace Old Role',
        ]);
        $systemRole = $this->createRole([
            'code' => 'replace-system-role',
            'name' => 'Replace System Role',
            'is_system' => true,
            'is_assignable' => true,
        ]);

        $existingRole = new IamUserRoles;
        $existingRole->id_iam_users = $user->getKey();
        $existingRole->id_iam_roles = $oldRole->getKey();
        $existingRole->saveOrFail();

        $this->actingAs($actor, 'api')->putJson("/api/iam/users/{$user->id}/roles", [
            'role_ids' => [$systemRole->id],
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.roles.0.id', $systemRole->id)
            ->assertJsonMissingPath('data.roles.1');
    }

    public function test_replace_user_roles_allows_removing_every_role(): void
    {
        $this->disablePermissionMiddleware();

        $actor = $this->createUser([
            'username' => 'clear-role-actor',
            'email' => 'clear-role-actor@example.test',
        ]);
        $user = $this->createUser([
            'username' => 'clear-role-target',
            'email' => 'clear-role-target@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'clear-role',
            'name' => 'Clear Role',
        ]);

        $existingRole = new IamUserRoles;
        $existingRole->id_iam_users = $user->getKey();
        $existingRole->id_iam_roles = $role->getKey();
        $existingRole->saveOrFail();

        $this->actingAs($actor, 'api')->putJson("/api/iam/users/{$user->id}/roles", [
            'role_ids' => [],
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(0, 'data.roles');
    }

    public function test_delete_user_allows_user_with_system_role_when_user_is_not_system(): void
    {
        $this->disablePermissionMiddleware();

        $actor = $this->createUser([
            'username' => 'delete-system-role-actor',
            'email' => 'delete-system-role-actor@example.test',
        ]);
        $user = $this->createUser([
            'username' => 'delete-system-role-target',
            'email' => 'delete-system-role-target@example.test',
            'is_system' => false,
        ]);
        $role = $this->createRole([
            'code' => 'delete-system-role',
            'name' => 'Delete System Role',
            'is_system' => true,
            'is_assignable' => true,
        ]);

        $userRole = new IamUserRoles;
        $userRole->id_iam_users = $user->getKey();
        $userRole->id_iam_roles = $role->getKey();
        $userRole->saveOrFail();

        $this->actingAs($actor, 'api')->deleteJson("/api/iam/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $user->id);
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
}
