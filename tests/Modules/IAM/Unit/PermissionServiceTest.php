<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\PermissionService;
use App\Modules\IAM\Application\Services\ScopeAccessService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleAccessScopeRules;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserAccessScopes;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Support\Str;

final class PermissionServiceTest extends IamUnitTestCase
{
    private PermissionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootBaseContainer();
        $this->bootLiveDatabase();
        $this->arrayCacheMock();

        $this->service = new PermissionService(new IamCacheService, new ScopeAccessService);
    }

    public function test_direct_denied_permission_wins(): void
    {
        $user = $this->createUser(['password_policy_id' => 'auto']);
        $permissionCode = 'iam.user.index.'.Str::lower(Str::random(6));
        $permissionId = $this->seedPermission($permissionCode);

        IamUserPermissions::query()->insert([
            'id_iam_users' => $user->id,
            'id_iam_permissions' => $permissionId,
            'is_allowed' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = $this->service->evaluate((string) $user->id, $permissionCode);

        self::assertFalse($result['allowed']);
        self::assertSame('direct_deny', $result['reason']);
    }

    public function test_role_permission_allows_when_role_grants_permission(): void
    {
        $user = $this->createUser(['password_policy_id' => 'auto']);
        $permissionCode = 'iam.role.store.'.Str::lower(Str::random(6));
        $permissionId = $this->seedPermission($permissionCode);
        $roleId = $this->seedRole('iam_admin');

        IamUserRoles::query()->insert([
            'id_iam_users' => $user->id,
            'id_iam_roles' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        IamRolePermissions::query()->insert([
            'id_iam_roles' => $roleId,
            'id_iam_permissions' => $permissionId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = $this->service->evaluate((string) $user->id, $permissionCode);

        self::assertTrue($result['allowed']);
        self::assertSame('role_permission', $result['reason']);
        self::assertSame([$roleId], $result['role_ids']);
    }

    public function test_role_permission_expands_all_route_codes_from_same_permission_group(): void
    {
        $user = $this->createUser(['password_policy_id' => 'auto']);
        $permissionCodeA = 'keuangan.report.summary_biaya_perkuliahan_aktif.'.Str::lower(Str::random(6));
        $permissionCodeB = 'keuangan.report.biaya_perkuliahan_semesteran.'.Str::lower(Str::random(6));
        $permissionId = $this->seedPermission($permissionCodeA);
        $roleId = $this->seedRole('finance_admin');

        $this->attachRouteBinding($permissionId, $permissionCodeB);

        IamUserRoles::query()->insert([
            'id_iam_users' => $user->id,
            'id_iam_roles' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        IamRolePermissions::query()->insert([
            'id_iam_roles' => $roleId,
            'id_iam_permissions' => $permissionId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $summary = $this->service->authorizationSummary((string) $user->id);

        self::assertContains($permissionCodeA, $summary['permission_codes']);
        self::assertContains($permissionCodeB, $summary['permission_codes']);
        self::assertSame([$roleId], $summary['permission_role_ids'][$permissionCodeA]);
        self::assertSame([$roleId], $summary['permission_role_ids'][$permissionCodeB]);
        self::assertSame($permissionId, $summary['permission_ids'][$permissionCodeA]);
        self::assertSame($permissionId, $summary['permission_ids'][$permissionCodeB]);
    }

    public function test_scope_denied_returns_false_even_when_role_grants_permission(): void
    {
        $user = $this->createUser(['password_policy_id' => 'auto']);
        $permissionCode = 'iam.user.update.'.Str::lower(Str::random(6));
        $permissionId = $this->seedPermission($permissionCode);
        $roleId = $this->seedRole('faculty_operator');
        $scopeCode = 'campus_'.Str::lower(Str::random(6));
        $scopeTypeId = (string) $this->createAccessScopeType([
            'code' => $scopeCode,
            'name' => 'Campus',
            'is_system' => true,
            'sort_order' => 10,
        ])->id;

        IamUserRoles::query()->insert([
            'id_iam_users' => $user->id,
            'id_iam_roles' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        IamRolePermissions::query()->insert([
            'id_iam_roles' => $roleId,
            'id_iam_permissions' => $permissionId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        IamRoleAccessScopeRules::query()->insert([
            'id_iam_roles' => $roleId,
            'id_iam_access_scope_types' => $scopeTypeId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        IamUserAccessScopes::query()->insert([
            'id_iam_users' => $user->id,
            'id_iam_access_scope_types' => $scopeTypeId,
            'scope_value' => 'campus-a',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = $this->service->evaluate((string) $user->id, $permissionCode, [
            'scope_values' => [
                $scopeCode => ['campus-b'],
            ],
        ]);

        self::assertFalse($result['allowed']);
        self::assertSame('scope_denied', $result['reason']);
        self::assertSame('scope_mismatch', $result['scope']['reason']);
        self::assertSame($scopeCode, $result['scope']['missing_scope_types'][0]['code']);
    }

    private function seedPermission(string $code): string
    {
        $permission = new IamPermissions;
        $permission->code = $code;
        $permission->name = Str::headline(str_replace('.', ' ', $code));
        $permission->module = explode('.', $code)[0] ?? 'iam';
        $permission->category = explode('.', $code)[1] ?? 'management';
        $permission->status = 'active';
        $permission->is_system = false;
        $permission->is_assignable = true;
        $permission->metadata = [];
        $permission->save();

        $route = new IamRoutes;
        $route->method = 'TEST';
        $route->uri_pattern = '__tests__/permissions/'.str_replace('.', '/', $code);
        $route->permission_code = $code;
        $route->save();

        IamRoutesPermissions::query()->create([
            'id_iam_routes' => $route->getKey(),
            'id_iam_permissions' => $permission->getKey(),
        ]);

        return (string) $permission->getKey();
    }

    private function attachRouteBinding(string $permissionId, string $code): void
    {
        $route = new IamRoutes;
        $route->method = 'TEST';
        $route->uri_pattern = '__tests__/permissions/'.str_replace('.', '/', $code);
        $route->permission_code = $code;
        $route->save();

        IamRoutesPermissions::query()->create([
            'id_iam_routes' => $route->getKey(),
            'id_iam_permissions' => $permissionId,
        ]);
    }

    private function seedRole(string $code): string
    {
        $code = $code.'_'.Str::lower(Str::random(6));
        $role = new IamRoles;
        $role->code = $code;
        $role->name = $code;
        $role->status = 'active';
        $role->is_system = false;
        $role->is_assignable = true;
        $role->metadata = [];
        $role->save();

        return (string) $role->getKey();
    }
}
