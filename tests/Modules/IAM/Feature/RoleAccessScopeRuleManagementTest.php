<?php

namespace Tests\Modules\IAM\Feature;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Infrastructure\Eloquent\IamAccessScopeTypes;
use App\Modules\IAM\Infrastructure\Eloquent\IamAuditEvents;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleAccessScopeRules;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class RoleAccessScopeRuleManagementTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->hasManagementRoutes()) {
            $this->markTestSkipped('Role access scope rule management routes are not registered yet.');
        }
    }

    public function test_replace_role_access_scope_rules_persists_rows_invalidates_cache_and_writes_audit_event(): void
    {
        $actor = $this->createUser([
            'username' => 'role-scope-manager',
            'email' => 'role-scope-manager@example.test',
        ]);
        $member = $this->createUser([
            'username' => 'role-scope-member',
            'email' => 'role-scope-member@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'role-scope-target',
            'name' => 'Role Scope Target',
        ]);
        $scopeA = $this->createAccessScopeType([
            'code' => 'campus_scope_a',
            'name' => 'Campus Scope A',
        ]);
        $scopeB = $this->createAccessScopeType([
            'code' => 'faculty_scope_b',
            'name' => 'Faculty Scope B',
        ]);

        $userRole = new IamUserRoles;
        $userRole->user_id = (string) $member->id;
        $userRole->role_id = (string) $role->id;
        $userRole->save();

        $this->grantRoutePermission($actor, 'iam.role.access_scope_rules.view', 'GET', 'api/iam/roles/{roleId}/access-scope-rules');
        $this->grantRoutePermission($actor, 'iam.role.access_scope_rules.replace', 'PUT', 'api/iam/roles/{roleId}/access-scope-rules');

        $cache = app(IamCacheService::class);
        $cache->rememberUserLoginSnapshot((string) $member->uid, fn (): array => ['uid' => (string) $member->uid, 'summary' => []]);
        $auditCountBefore = IamAuditEvents::query()->count();

        $response = $this->actingAs($actor, 'api')->putJson("/api/iam/roles/{$role->id}/access-scope-rules", [
            'access_scope_type_ids' => [
                (string) $scopeA->id,
                (string) $scopeB->id,
            ],
        ], [
            'X-Request-Id' => '92929292-9292-9292-9292-929292929292',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', (string) $role->id)
            ->assertJsonCount(2, 'data.access_scope_types');

        $role->refresh();
        $role->load('accessScopeTypes');

        self::assertCount(2, $role->accessScopeTypes);
        self::assertSame($auditCountBefore + 1, IamAuditEvents::query()->count());
        self::assertFalse(Cache::has($cache->userLoginCacheKey((string) $member->uid)));

        $latestAudit = IamAuditEvents::query()->latest('created_at')->firstOrFail();
        self::assertSame((string) $actor->id, (string) $latestAudit->actor_id);
        self::assertSame((string) $role->id, (string) $latestAudit->entity_id);
    }

    public function test_index_role_access_scope_rules_returns_scope_types(): void
    {
        $actor = $this->createUser([
            'username' => 'role-scope-viewer',
            'email' => 'role-scope-viewer@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'role-scope-view-target',
            'name' => 'Role Scope View Target',
        ]);
        $scope = $this->createAccessScopeType([
            'code' => 'program_scope',
            'name' => 'Program Scope',
        ]);

        $rule = new IamRoleAccessScopeRules;
        $rule->role_id = (string) $role->id;
        $rule->access_scope_type_id = (string) $scope->id;
        $rule->save();
        $this->grantRoutePermission($actor, 'iam.role.access_scope_rules.view', 'GET', 'api/iam/roles/{roleId}/access-scope-rules');

        $this->actingAs($actor, 'api')
            ->getJson("/api/iam/roles/{$role->id}/access-scope-rules")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment([
                'id' => (string) $scope->id,
                'code' => 'program_scope',
                'name' => 'Program Scope',
            ]);
    }

    public function test_duplicate_role_access_scope_type_ids_return_validation_error(): void
    {
        $actor = $this->createUser([
            'username' => 'role-scope-validator',
            'email' => 'role-scope-validator@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'role-scope-validator-target',
            'name' => 'Role Scope Validator Target',
        ]);
        $scope = $this->createAccessScopeType([
            'code' => 'duplicate_scope',
            'name' => 'Duplicate Scope',
        ]);

        $this->grantRoutePermission($actor, 'iam.role.access_scope_rules.replace', 'PUT', 'api/iam/roles/{roleId}/access-scope-rules');

        $response = $this->actingAs($actor, 'api')->putJson("/api/iam/roles/{$role->id}/access-scope-rules", [
            'access_scope_type_ids' => [
                (string) $scope->id,
                (string) $scope->id,
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::VALIDATION_ERROR->value);
    }

    public function test_system_role_access_scope_rules_cannot_be_replaced(): void
    {
        $this->disablePermissionMiddleware();

        $actor = $this->createUser([
            'username' => 'role-scope-system-actor',
            'email' => 'role-scope-system-actor@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'role-scope-system',
            'name' => 'Role Scope System',
            'is_system' => true,
        ]);
        $scope = $this->createAccessScopeType([
            'code' => 'system_block_scope',
            'name' => 'System Block Scope',
        ]);

        $this->actingAs($actor, 'api')
            ->putJson("/api/iam/roles/{$role->id}/access-scope-rules", [
                'access_scope_type_ids' => [(string) $scope->id],
            ])
            ->assertForbidden();
    }

    public function test_role_access_scope_rule_management_requires_permission(): void
    {
        $actor = $this->createUser([
            'username' => 'role-scope-no-access',
            'email' => 'role-scope-no-access@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'role-scope-no-access-target',
            'name' => 'Role Scope No Access Target',
        ]);
        $scope = $this->createAccessScopeType([
            'code' => 'protected_scope',
            'name' => 'Protected Scope',
        ]);

        $this->ensureRoutePermissionExists('iam.role.access_scope_rules.replace', 'PUT', 'api/iam/roles/{roleId}/access-scope-rules');

        $response = $this->actingAs($actor, 'api')->putJson("/api/iam/roles/{$role->id}/access-scope-rules", [
            'access_scope_type_ids' => [(string) $scope->id],
        ]);

        $response->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::FORBIDDEN->value);
    }

    private function hasManagementRoutes(): bool
    {
        $expected = [
            ['GET', 'api/iam/roles/{roleId}/access-scope-rules'],
            ['PUT', 'api/iam/roles/{roleId}/access-scope-rules'],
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

    private function createAccessScopeType(array $attributes = []): IamAccessScopeTypes
    {
        $scopeType = new IamAccessScopeTypes;
        $scopeType->id = (string) ($attributes['id'] ?? Str::uuid());
        $scopeType->code = (string) ($attributes['code'] ?? 'scope_'.Str::lower(Str::random(8)));
        $scopeType->name = (string) ($attributes['name'] ?? 'Scope Type');
        $scopeType->description = $attributes['description'] ?? null;
        $scopeType->status = (string) ($attributes['status'] ?? 'active');
        $scopeType->is_system = (bool) ($attributes['is_system'] ?? false);
        $scopeType->sort_order = (int) ($attributes['sort_order'] ?? 10);
        $scopeType->metadata = $attributes['metadata'] ?? [];
        $scopeType->save();

        return $scopeType;
    }
}
