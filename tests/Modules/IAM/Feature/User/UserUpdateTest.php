<?php

namespace Tests\Modules\IAM\Feature\User;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Actions\UpdateUserAction;
use App\Modules\IAM\Application\DTO\UpdateUserData;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class UserUpdateTest extends IamFeatureTestCase
{
    public function test_update_user_persists_changes_and_hashes_password(): void
    {
        $actor = $this->createUser([
            'username' => 'user-editor',
            'email' => 'user-editor@example.test',
        ]);
        $target = $this->createUser([
            'id' => 9633,
            'username' => 'old-user',
            'email' => 'old-user@example.test',
            'status' => 'active',
            'user_type' => 'user',
            'is_assignable' => true,
            'must_change_password' => false,
            'metadata' => ['seed' => true],
        ]);

        $this->grantRoutePermission($actor, 'iam.user.update', 'PUT', 'api/iam/users/{userId}');

        $response = $this->actingAs($actor, 'api')->putJson("/api/iam/users/{$target->id}", [
            'username' => 'updated-user',
            'email' => 'updated-user@example.test',
            'password' => 'NewSecret123!456',
            'status' => 'locked',
            'user_type' => 'admin',
            'is_assignable' => false,
            'must_change_password' => true,
            'metadata' => [
                'source' => 'integration',
                'updated_by' => 'codex',
            ],
        ], [
            'X-Request-Id' => '63636363-6363-4636-8636-636363636363',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', 9633)
            ->assertJsonPath('data.username', 'updated-user')
            ->assertJsonPath('data.email', 'updated-user@example.test')
            ->assertJsonPath('data.status', 'locked')
            ->assertJsonPath('data.user_type', 'admin')
            ->assertJsonPath('data.is_assignable', false)
            ->assertJsonPath('data.must_change_password', true);
    }

    public function test_update_user_rejects_invalid_password(): void
    {
        $actor = $this->createUser([
            'username' => 'user-validator',
            'email' => 'user-validator@example.test',
        ]);
        $target = $this->createUser([
            'id' => 634,
            'username' => 'validate-target',
            'email' => 'validate-target@example.test',
        ]);

        $this->grantRoutePermission($actor, 'iam.user.update', 'PUT', 'api/iam/users/{userId}');

        $this->actingAs($actor, 'api')->putJson("/api/iam/users/{$target->id}", [
            'password' => 'short',
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::VALIDATION_ERROR->value);
    }

    public function test_update_user_requires_permission(): void
    {
        $actor = $this->createUser([
            'username' => 'user-no-access',
            'email' => 'user-no-access@example.test',
        ]);
        $target = $this->createUser([
            'id' => 635,
            'username' => 'permission-target',
            'email' => 'permission-target@example.test',
        ]);

        $this->ensureRoutePermissionExists('iam.user.update', 'PUT', 'api/iam/users/{userId}');

        $this->actingAs($actor, 'api')->putJson("/api/iam/users/{$target->id}", [
            'username' => 'blocked-user',
        ])->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::FORBIDDEN->value);
    }

    public function test_update_user_action_hashes_password_like_insert(): void
    {
        $actor = $this->createUser([
            'username' => 'user-action-actor',
            'email' => 'user-action-actor@example.test',
        ]);
        $target = $this->createUser([
            'username' => 'action-target',
            'email' => 'action-target@example.test',
        ]);

        $updated = app(UpdateUserAction::class)->execute(
            $target,
            new UpdateUserData(
                username: null,
                email: null,
                password: 'NewSecret123!456',
                status: null,
                userType: null,
                passwordPolicyId: null,
                isAssignable: null,
                mustChangePassword: null,
                metadata: null,
            ),
            $actor
        );

        self::assertTrue(Hash::check('NewSecret123!456', (string) $updated->password_hash));
        self::assertSame((string) $target->getKey(), (string) $updated->getKey());
    }

    public function test_update_user_replaces_roles_when_role_ids_are_sent(): void
    {
        $actor = $this->createUser([
            'username' => 'user-role-actor',
            'email' => 'user-role-actor@example.test',
        ]);
        $target = $this->createUser([
            'username' => 'user-role-target',
            'email' => 'user-role-target@example.test',
        ]);
        $oldRole = $this->createRole([
            'code' => 'role-old-'.Str::lower(Str::random(6)),
            'name' => 'Old Role',
        ]);
        $newRole = $this->createRole([
            'code' => 'role-new-'.Str::lower(Str::random(6)),
            'name' => 'New Role',
        ]);

        $existingRole = new IamUserRoles;
        $existingRole->id_iam_users = $target->getKey();
        $existingRole->id_iam_roles = $oldRole->getKey();
        $existingRole->saveOrFail();

        $this->grantRoutePermission($actor, 'iam.user.update', 'PUT', 'api/iam/users/{userId}');

        $response = $this->actingAs($actor, 'api')->putJson("/api/iam/users/{$target->id}", [
            'role_ids' => [(int) $newRole->id],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.roles.0.id', (int) $newRole->id)
            ->assertJsonMissingPath('data.roles.1');
    }

    public function test_update_user_rejects_non_assignable_role_with_validation_style_error(): void
    {
        $actor = $this->createUser([
            'username' => 'user-role-validator',
            'email' => 'user-role-validator@example.test',
        ]);
        $target = $this->createUser([
            'username' => 'user-role-invalid-target',
            'email' => 'user-role-invalid-target@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'role-nonassignable-'.Str::lower(Str::random(6)),
            'name' => 'Non Assignable Role',
            'is_assignable' => false,
        ]);

        $this->grantRoutePermission($actor, 'iam.user.update', 'PUT', 'api/iam/users/{userId}');

        $this->actingAs($actor, 'api')->putJson("/api/iam/users/{$target->id}", [
            'role_ids' => [(int) $role->id],
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'This role is not assignable.')
            ->assertJsonPath('code', 'ROLE_NOT_ASSIGNABLE');
    }

    public function test_update_user_allows_system_role_when_sent_in_role_ids(): void
    {
        $actor = $this->createUser([
            'username' => 'user-system-role-actor',
            'email' => 'user-system-role-actor@example.test',
        ]);
        $target = $this->createUser([
            'username' => 'user-system-role-target',
            'email' => 'user-system-role-target@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'role-system-'.Str::lower(Str::random(6)),
            'name' => 'System Role',
            'is_system' => true,
            'is_assignable' => true,
        ]);

        $this->grantRoutePermission($actor, 'iam.user.update', 'PUT', 'api/iam/users/{userId}');

        $this->actingAs($actor, 'api')->putJson("/api/iam/users/{$target->id}", [
            'role_ids' => [(int) $role->id],
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.roles.0.id', (int) $role->id);
    }

    public function test_update_user_does_not_remove_an_existing_system_role(): void
    {
        $actor = $this->createUser([
            'username' => 'user-system-role-preserve-actor',
            'email' => 'user-system-role-preserve-actor@example.test',
        ]);
        $target = $this->createUser([
            'username' => 'user-system-role-preserve-target',
            'email' => 'user-system-role-preserve-target@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'role-system-preserve-'.Str::lower(Str::random(6)),
            'name' => 'Preserved System Role',
            'is_system' => true,
            'is_assignable' => true,
        ]);
        IamUserRoles::query()->create([
            'id_iam_users' => $target->getKey(),
            'id_iam_roles' => $role->getKey(),
        ]);

        $this->grantRoutePermission($actor, 'iam.user.update', 'PUT', 'api/iam/users/{userId}');

        $this->actingAs($actor, 'api')
            ->putJson("/api/iam/users/{$target->id}", ['role_ids' => []])
            ->assertOk()
            ->assertJsonPath('data.roles.0.id', (int) $role->id);

        self::assertTrue(IamUserRoles::query()
            ->where('id_iam_users', $target->getKey())
            ->where('id_iam_roles', $role->getKey())
            ->exists());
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
        $permission->name = Str::headline(str_replace(['.', '_'], ' ', $code));
        $permission->module = 'IAM';
        $permission->category = 'user';
        $permission->status = 'active';
        $permission->is_system = false;
        $permission->is_assignable = true;
        $permission->save();

        return $permission;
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
        $permission->module = $attributes['module'] ?? ($segments[0] ?? 'iam');
        $permission->category = $attributes['category'] ?? ($segments[1] ?? 'test');
        $permission->status = (string) ($attributes['status'] ?? 'active');
        $permission->is_system = (bool) ($attributes['is_system'] ?? false);
        $permission->is_assignable = (bool) ($attributes['is_assignable'] ?? true);
        $permission->metadata = $attributes['metadata'] ?? [];
        $permission->save();

        return $permission;
    }
}
