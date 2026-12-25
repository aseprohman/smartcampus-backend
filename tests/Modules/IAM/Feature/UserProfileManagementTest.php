<?php

namespace Tests\Modules\IAM\Feature;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Infrastructure\Eloquent\IamAuditEvents;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserProfiles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Str;

final class UserProfileManagementTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->hasManagementRoutes()) {
            $this->markTestSkipped('User profile management routes are not registered yet.');
        }
    }

    public function test_update_existing_user_profile_persists_changes_and_writes_audit_event(): void
    {
        $actor = $this->createUser([
            'username' => 'profile-editor',
            'email' => 'profile-editor@example.test',
        ]);
        $target = $this->createUser([
            'username' => 'profile-target',
            'email' => 'profile-target@example.test',
        ]);
        $profile = new IamUserProfiles;
        $profile->user_id = (string) $target->id;
        $profile->first_name = 'Old';
        $profile->last_name = 'Name';
        $profile->full_name = 'Old Name';
        $profile->save();

        $this->grantRoutePermission($actor, 'iam.user.profile.update', 'PUT', 'api/iam/users/{userId}/profile');
        $this->grantRoutePermission($actor, 'iam.user.profile.view', 'GET', 'api/iam/users/{userId}/profile');
        $auditCountBefore = IamAuditEvents::query()->count();

        $response = $this->actingAs($actor, 'api')->putJson("/api/iam/users/{$target->id}/profile", [
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'phone' => '08123456789',
            'locale' => 'id',
            'timezone' => 'Asia/Jakarta',
            'bio' => 'Main campus administrator',
            'metadata' => ['channel' => 'web'],
        ], [
            'X-Request-Id' => '93939393-9393-9393-9393-939393939393',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', (string) $target->id)
            ->assertJsonPath('data.profile.first_name', 'Super')
            ->assertJsonPath('data.profile.full_name', 'Super Admin');

        $profile->refresh();
        self::assertSame('Super', $profile->first_name);
        self::assertSame('Admin', $profile->last_name);
        self::assertSame('Super Admin', $profile->full_name);
        self::assertSame($auditCountBefore + 1, IamAuditEvents::query()->count());
    }

    public function test_update_user_profile_creates_profile_when_missing(): void
    {
        $actor = $this->createUser([
            'username' => 'profile-creator',
            'email' => 'profile-creator@example.test',
        ]);
        $target = $this->createUser([
            'username' => 'profile-missing',
            'email' => 'profile-missing@example.test',
        ]);

        $this->grantRoutePermission($actor, 'iam.user.profile.update', 'PUT', 'api/iam/users/{userId}/profile');

        $this->actingAs($actor, 'api')
            ->putJson("/api/iam/users/{$target->id}/profile", [
                'first_name' => 'Campus',
                'last_name' => 'Operator',
            ])
            ->assertOk()
            ->assertJsonPath('data.profile.first_name', 'Campus')
            ->assertJsonPath('data.profile.full_name', 'Campus Operator');

        $profile = IamUserProfiles::query()->where('user_id', (string) $target->id)->firstOrFail();
        self::assertSame('Campus', $profile->first_name);
        self::assertSame('Campus Operator', $profile->full_name);
    }

    public function test_user_profile_validation_failure_returns_standard_validation_error(): void
    {
        $actor = $this->createUser([
            'username' => 'profile-validator',
            'email' => 'profile-validator@example.test',
        ]);
        $target = $this->createUser([
            'username' => 'profile-validator-target',
            'email' => 'profile-validator-target@example.test',
        ]);

        $this->grantRoutePermission($actor, 'iam.user.profile.update', 'PUT', 'api/iam/users/{userId}/profile');

        $response = $this->actingAs($actor, 'api')->putJson("/api/iam/users/{$target->id}/profile", [
            'avatar_path' => '/storage/avatars/me.png',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::VALIDATION_ERROR->value);
    }

    public function test_user_profile_management_requires_permission(): void
    {
        $actor = $this->createUser([
            'username' => 'profile-no-access',
            'email' => 'profile-no-access@example.test',
        ]);
        $target = $this->createUser([
            'username' => 'profile-no-access-target',
            'email' => 'profile-no-access-target@example.test',
        ]);

        $this->ensureRoutePermissionExists('iam.user.profile.update', 'PUT', 'api/iam/users/{userId}/profile');

        $response = $this->actingAs($actor, 'api')->putJson("/api/iam/users/{$target->id}/profile", [
            'first_name' => 'Denied',
        ]);

        $response->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::FORBIDDEN->value);
    }

    public function test_show_user_profile_returns_nested_profile_data(): void
    {
        $actor = $this->createUser([
            'username' => 'profile-viewer',
            'email' => 'profile-viewer@example.test',
        ]);
        $target = $this->createUser([
            'username' => 'profile-view-target',
            'email' => 'profile-view-target@example.test',
        ]);
        $profile = new IamUserProfiles;
        $profile->user_id = (string) $target->id;
        $profile->first_name = 'Profile';
        $profile->last_name = 'Viewer';
        $profile->full_name = 'Profile Viewer';
        $profile->locale = 'id';
        $profile->save();

        $this->grantRoutePermission($actor, 'iam.user.profile.view', 'GET', 'api/iam/users/{userId}/profile');

        $this->actingAs($actor, 'api')
            ->getJson("/api/iam/users/{$target->id}/profile")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.profile.first_name', 'Profile')
            ->assertJsonPath('data.profile.locale', 'id');
    }

    private function hasManagementRoutes(): bool
    {
        $expected = [
            ['GET', 'api/iam/users/{userId}/profile'],
            ['PUT', 'api/iam/users/{userId}/profile'],
        ];

        foreach ($expected as [$method, $uri]) {
            if (! $this->routeExists($method, $uri)) {
                return false;
            }
        }

        return true;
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

        return $this->createPermission([
            'code' => $code,
            'name' => Str::headline(str_replace('.', ' ', $code)),
        ]);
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

        $this->ensureRoutePermissionExists($code, 'TEST', '__tests__/permissions/'.str_replace('.', '/', $code), (string) $permission->id);

        return $permission;
    }
}
