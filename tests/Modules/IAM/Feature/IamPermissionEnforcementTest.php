<?php

namespace Tests\Modules\IAM\Feature;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Support\Str;

final class IamPermissionEnforcementTest extends IamFeatureTestCase
{
    public function test_protected_route_requires_authentication(): void
    {
        $this->ensureRoutePermissionExists('iam.oauth_client.index', 'GET', 'api/iam/oauth-clients');

        $response = $this->getJson('/api/iam/oauth-clients');

        $response->assertStatus(401);
    }

    public function test_actor_without_permission_gets_forbidden(): void
    {
        $actor = $this->createUser([
            'username' => 'iam-no-permission',
            'email' => 'iam-no-permission@example.test',
        ]);
        $this->ensureRoutePermissionExists('iam.oauth_client.index', 'GET', 'api/iam/oauth-clients');

        $response = $this->actingAs($actor, 'api')->getJson('/api/iam/oauth-clients');

        $response->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::FORBIDDEN->value);
    }

    public function test_actor_with_permission_can_access_protected_route(): void
    {
        $actor = $this->createUser([
            'username' => 'iam-has-permission',
            'email' => 'iam-has-permission@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.oauth_client.index', 'GET', 'api/iam/oauth-clients');

        $this->actingAs($actor, 'api')
            ->getJson('/api/iam/oauth-clients')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    private function grantRoutePermission(IamUsers $actor, string $permissionCode, string $method, string $uriPattern): void
    {
        $permission = IamPermissions::query()->where('code', $permissionCode)->first();

        if (! $permission instanceof IamPermissions) {
            $permission = new IamPermissions;
            $permission->code = $permissionCode;
            $permission->name = Str::headline(str_replace('.', ' ', $permissionCode));
            $permission->module = explode('.', $permissionCode)[0] ?? 'iam';
            $permission->category = explode('.', $permissionCode)[1] ?? 'management';
            $permission->status = 'active';
            $permission->is_system = false;
            $permission->is_assignable = true;
            $permission->save();
        }

        $this->ensureRoutePermissionExists($permissionCode, $method, $uriPattern, (string) $permission->id);

        $role = new IamRoles;
        $role->code = 'permission-role-'.Str::lower(Str::random(6));
        $role->name = 'Permission Role';
        $role->status = 'active';
        $role->is_system = false;
        $role->is_assignable = true;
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
            ->first() ?? new IamRoutesPermissions;

        $routePermission->method = strtoupper($method);
        $routePermission->uri_pattern = $uriPattern;
        $routePermission->id_iam_permissions = $permissionId;
        $routePermission->save();
    }
}
