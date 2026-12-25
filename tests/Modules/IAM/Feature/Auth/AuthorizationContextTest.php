<?php

namespace Tests\Modules\IAM\Feature\Auth;

use App\Modules\IAM\Application\Services\AuthorizationContextResponseBuilder;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\PermissionService;
use App\Modules\IAM\Infrastructure\Eloquent\IamMenus;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleMenus;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsersMapping;
use Illuminate\Support\Facades\Cache;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class AuthorizationContextTest extends IamFeatureTestCase
{
    public function test_authorization_endpoint_returns_mapping_keys_and_rebuilds_legacy_login_snapshot(): void
    {
        $user = $this->createUser([
            'username' => 'authz-user-mapping',
            'email' => 'authz-user-mapping@example.test',
        ]);

        IamUsersMapping::query()->create([
            'id_iam_users' => $user->id,
        ]);

        $cache = app(IamCacheService::class);
        $cacheKey = $cache->userLoginCacheKey((string) $user->uid);

        Cache::put($cacheKey, [
            'uid' => (string) $user->uid,
            'user_id' => (string) $user->id,
            'username' => $user->username,
            'profile' => [],
            'permissions' => [],
            'roles' => [],
            'scopes' => [],
            'menus' => [],
            'summary' => [],
            'cached_at' => now()->toISOString(),
        ], 300);

        $this->actingAs($user, 'api')
            ->getJson('/api/iam/auth/authorization')
            ->assertOk()
            ->assertJsonStructure([
                'data' => ['mahasiswa', 'dosenstaff', 'pmbcalon', 'identity', 'user' => ['name']],
            ])
            ->assertJsonPath('data.mahasiswa', null)
            ->assertJsonPath('data.dosenstaff', null)
            ->assertJsonPath('data.pmbcalon', null);

        $snapshot = Cache::get($cacheKey);

        self::assertIsArray($snapshot);
        self::assertArrayHasKey('mahasiswa', $snapshot);
        self::assertArrayHasKey('dosenstaff', $snapshot);
        self::assertArrayHasKey('pmbcalon', $snapshot);
    }

    public function test_authorization_context_serializes_all_mapping_ids(): void
    {
        $user = $this->createUser([
            'username' => 'authz-user-mapping-values',
            'email' => 'authz-user-mapping-values@example.test',
            'must_change_password' => true,
        ]);

        $user->setRelation('mapping', new IamUsersMapping([
            'id_iam_users' => $user->id,
            'id_mahasiswa' => 101,
            'id_dosen_staff' => 202,
            'id_pmb_calon' => 303,
        ]));

        $payload = app(AuthorizationContextResponseBuilder::class)->build($user);

        self::assertSame(101, $payload['mahasiswa']);
        self::assertSame(202, $payload['dosenstaff']);
        self::assertSame(303, $payload['pmbcalon']);

        $snapshot = app(PermissionService::class)->userLoginSnapshotForUser($user);

        self::assertSame(101, $snapshot['mahasiswa']);
        self::assertSame(202, $snapshot['dosenstaff']);
        self::assertSame(303, $snapshot['pmbcalon']);

        $cacheKey = app(IamCacheService::class)->userLoginCacheKey((string) $user->uid);
        self::assertSame(101, Cache::get($cacheKey)['mahasiswa'] ?? null);
        self::assertSame(202, Cache::get($cacheKey)['dosenstaff'] ?? null);
        self::assertSame(303, Cache::get($cacheKey)['pmbcalon'] ?? null);
    }

    public function test_authorization_endpoint_returns_roles_permissions_and_scopes_for_authenticated_user(): void
    {
        $user = $this->createUser([
            'username' => 'authz-user',
            'email' => 'authz-user@example.test',
        ]);

        $roleCode = 'authz_role_'.strtolower((string) $user->id);
        $permissionCode = 'iam.user.index.authz.'.strtolower((string) $user->id);

        $role = new IamRoles;
        $role->code = $roleCode;
        $role->name = 'Authz Role';
        $role->status = 'active';
        $role->is_system = false;
        $role->is_assignable = true;
        $role->metadata = [];
        $role->save();

        $permission = new IamPermissions;
        $permission->code = $permissionCode;
        $permission->name = 'Permission';
        $permission->status = 'active';
        $permission->is_system = false;
        $permission->is_assignable = true;
        $permission->metadata = [];
        $permission->save();

        $userRole = new IamUserRoles;
        $userRole->id_iam_users = $user->id;
        $userRole->id_iam_roles = $role->id;
        $userRole->save();

        $rolePermission = new IamRolePermissions;
        $rolePermission->id_iam_roles = $role->id;
        $rolePermission->id_iam_permissions = $permission->id;
        $rolePermission->save();

        $route = new IamRoutes;
        $route->method = 'GET';
        $route->uri_pattern = 'api/__tests__/authorization/'.$user->id;
        $route->permission_code = $permissionCode;
        $route->save();

        $routePermission = new IamRoutesPermissions;
        $routePermission->id_iam_routes = $route->id;
        $routePermission->id_iam_permissions = $permission->id;
        $routePermission->save();

        $parentMenu = new IamMenus;
        $parentMenu->text = 'Portal';
        $parentMenu->order = 1;
        $parentMenu->portal_mode = 'operator';
        $parentMenu->save();

        $childMenu = new IamMenus;
        $childMenu->text = 'User Management';
        $childMenu->url_path = 2001;
        $childMenu->parent = $parentMenu->id;
        $childMenu->order = 2;
        $childMenu->icon = 'users';
        $childMenu->portal_mode = 'operator';
        $childMenu->save();

        $roleMenu = new IamRoleMenus;
        $roleMenu->id_iam_menus = $childMenu->id;
        $roleMenu->id_iam_permissions = $permission->id;
        $roleMenu->save();

        $this->actingAs($user, 'api')
            ->getJson('/api/iam/auth/authorization', [
                'X-Request-Id' => '95000000-0000-4000-8000-000000000001',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Authorization context retrieved successfully.')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.username', $user->username)
            ->assertJsonPath('data.roles.0', $roleCode)
            ->assertJsonPath('data.role_details.0.id', $role->id)
            ->assertJsonPath('data.role_details.0.code', $roleCode)
            ->assertJsonPath('data.role_details.0.name', $role->name)
            ->assertJsonPath('data.permissions.0', $permissionCode)
            ->assertJsonPath('data.menus.0.text', 'Portal')
            ->assertJsonPath('data.menus.0.children.0.text', 'User Management')
            ->assertJsonPath('data.menus.0.children.0.url_path', 2001)
            ->assertJsonPath('meta.correlation_id', '95000000-0000-4000-8000-000000000001');
    }

    public function test_authorization_endpoint_returns_all_route_codes_bound_to_same_permission_group(): void
    {
        $user = $this->createUser([
            'username' => 'authz-multi-route',
            'email' => 'authz-multi-route@example.test',
        ]);

        $roleCode = 'authz_multi_route_'.strtolower((string) $user->id);
        $permissionCodeA = 'keuangan.report.summary_biaya_perkuliahan_aktif.'.strtolower((string) $user->id);
        $permissionCodeB = 'keuangan.report.biaya_perkuliahan_semesteran.'.strtolower((string) $user->id);

        $role = new IamRoles;
        $role->code = $roleCode;
        $role->name = 'Authz Multi Route';
        $role->status = 'active';
        $role->is_system = false;
        $role->is_assignable = true;
        $role->metadata = [];
        $role->save();

        $permission = new IamPermissions;
        $permission->code = $permissionCodeA;
        $permission->name = 'Permission';
        $permission->status = 'active';
        $permission->is_system = false;
        $permission->is_assignable = true;
        $permission->metadata = [];
        $permission->save();

        $userRole = new IamUserRoles;
        $userRole->id_iam_users = $user->id;
        $userRole->id_iam_roles = $role->id;
        $userRole->save();

        $rolePermission = new IamRolePermissions;
        $rolePermission->id_iam_roles = $role->id;
        $rolePermission->id_iam_permissions = $permission->id;
        $rolePermission->save();

        foreach ([
            $permissionCodeA => 'api/__tests__/authorization/multi-route-a/'.$user->id,
            $permissionCodeB => 'api/__tests__/authorization/multi-route-b/'.$user->id,
        ] as $permissionCode => $uriPattern) {
            $route = new IamRoutes;
            $route->method = 'GET';
            $route->uri_pattern = $uriPattern;
            $route->permission_code = $permissionCode;
            $route->save();

            $routePermission = new IamRoutesPermissions;
            $routePermission->id_iam_routes = $route->id;
            $routePermission->id_iam_permissions = $permission->id;
            $routePermission->save();
        }

        $response = $this->actingAs($user, 'api')
            ->getJson('/api/iam/auth/authorization')
            ->assertOk();

        $permissions = $response->json('data.permissions');

        self::assertContains($permissionCodeA, $permissions);
        self::assertContains($permissionCodeB, $permissions);
    }

    public function test_authorization_endpoint_rejects_unauthenticated_access(): void
    {
        $this->getJson('/api/iam/auth/authorization')
            ->assertStatus(401);
    }

    public function test_authorization_endpoint_hides_full_authorization_context_when_password_must_be_changed(): void
    {
        $user = $this->createUser([
            'username' => 'authz-must-change',
            'email' => 'authz-must-change@example.test',
            'must_change_password' => true,
        ]);

        $this->actingAs($user, 'api')
            ->getJson('/api/iam/auth/authorization')
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.must_change_password', true)
            ->assertJsonPath('data.roles', [])
            ->assertJsonPath('data.role_details', [])
            ->assertJsonPath('data.permissions', [])
            ->assertJsonPath('data.scopes', [])
            ->assertJsonPath('data.menus', []);
    }

    public function test_authorization_endpoint_hides_menu_when_direct_permission_is_denied(): void
    {
        $user = $this->createUser([
            'username' => 'authz-direct-deny',
            'email' => 'authz-direct-deny@example.test',
        ]);

        $permissionCode = 'iam.user.index.directdeny.'.strtolower((string) $user->id);

        $permission = new IamPermissions;
        $permission->code = $permissionCode;
        $permission->name = 'Permission';
        $permission->status = 'active';
        $permission->is_system = false;
        $permission->is_assignable = true;
        $permission->metadata = [];
        $permission->save();

        $route = new IamRoutes;
        $route->method = 'GET';
        $route->uri_pattern = 'api/__tests__/authorization/direct-deny/'.$user->id;
        $route->permission_code = $permissionCode;
        $route->save();

        $routePermission = new IamRoutesPermissions;
        $routePermission->id_iam_routes = $route->id;
        $routePermission->id_iam_permissions = $permission->id;
        $routePermission->save();

        $menu = new IamMenus;
        $menu->text = 'Denied Menu';
        $menu->url_path = 3001;
        $menu->order = 1;
        $menu->portal_mode = 'operator';
        $menu->save();

        $roleMenu = new IamRoleMenus;
        $roleMenu->id_iam_menus = $menu->id;
        $roleMenu->id_iam_permissions = $permission->id;
        $roleMenu->save();

        $directPermission = new IamUserPermissions;
        $directPermission->id_iam_users = $user->id;
        $directPermission->id_iam_permissions = $permission->id;
        $directPermission->is_allowed = false;
        $directPermission->save();

        $this->actingAs($user, 'api')
            ->getJson('/api/iam/auth/authorization')
            ->assertOk()
            ->assertJsonPath('data.permissions', [])
            ->assertJsonPath('data.menus', []);
    }
}
