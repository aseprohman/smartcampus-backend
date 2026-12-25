<?php

namespace Tests\Modules\IAM\Feature;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Infrastructure\Eloquent\IamAccessScopeTypes;
use App\Modules\IAM\Infrastructure\Eloquent\IamAuditEvents;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserAccessScopes;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;

final class AccessScopeTypeManagementTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->hasManagementRoutes()) {
            $this->markTestSkipped('Access scope type CRUD/lifecycle routes are not registered yet.');
        }
    }

    public function test_create_access_scope_type_persists_row_and_writes_audit_event(): void
    {
        $actor = $this->createUser([
            'username' => 'scope-creator',
            'email' => 'scope-creator@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.access_scope_type.store', 'POST', 'api/iam/access-scope-types');

        $response = $this->actingAs($actor, 'api')->postJson('/api/iam/access-scope-types', [
            'code' => ' CAMPUS_SCOPE ',
            'name' => 'Campus Scope',
            'description' => 'Scope for campus access.',
            'status' => 'active',
            'sort_order' => 15,
            'metadata' => ['level' => 'campus'],
        ], [
            'X-Request-Id' => '81818181-8181-8181-8181-818181818181',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.code', 'campus_scope')
            ->assertJsonPath('data.name', 'Campus Scope');

        $scopeType = IamAccessScopeTypes::query()->where('code', 'campus_scope')->firstOrFail();
        self::assertSame(15, $scopeType->sort_order);

        $latestAudit = IamAuditEvents::query()->latest('created_at')->firstOrFail();
        self::assertSame((string) $scopeType->id, (string) $latestAudit->entity_id);
    }

    public function test_update_and_show_access_scope_type_return_latest_state(): void
    {
        $actor = $this->createUser([
            'username' => 'scope-editor',
            'email' => 'scope-editor@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.access_scope_type.update', 'PUT', 'api/iam/access-scope-types/{accessScopeTypeId}');
        $this->grantRoutePermission($actor, 'iam.access_scope_type.show', 'GET', 'api/iam/access-scope-types/{accessScopeTypeId}');
        $this->grantRoutePermission($actor, 'iam.access_scope_type.index', 'GET', 'api/iam/access-scope-types');

        $scopeType = $this->createAccessScopeType([
            'code' => 'faculty_scope',
            'name' => 'Faculty Scope',
            'status' => 'inactive',
        ]);

        $this->actingAs($actor, 'api')->putJson("/api/iam/access-scope-types/{$scopeType->id}", [
            'name' => 'Faculty Scope Updated',
            'status' => 'active',
            'sort_order' => 99,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Faculty Scope Updated');

        $this->actingAs($actor, 'api')
            ->getJson("/api/iam/access-scope-types/{$scopeType->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Faculty Scope Updated')
            ->assertJsonPath('data.status', 'active');

        $this->actingAs($actor, 'api')
            ->getJson('/api/iam/access-scope-types?per_page=100')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $scopeType->id,
                'code' => 'faculty_scope',
                'name' => 'Faculty Scope Updated',
            ]);
    }

    public function test_system_access_scope_type_cannot_be_updated_or_deleted(): void
    {
        $this->disablePermissionMiddleware();

        $actor = $this->createUser([
            'username' => 'scope-system-actor',
            'email' => 'scope-system-actor@example.test',
        ]);
        $scopeType = $this->createAccessScopeType([
            'code' => 'system_scope',
            'name' => 'System Scope',
            'is_system' => true,
        ]);

        $this->actingAs($actor, 'api')
            ->putJson("/api/iam/access-scope-types/{$scopeType->id}", [
                'name' => 'Renamed System Scope',
            ])
            ->assertForbidden();

        $this->actingAs($actor, 'api')
            ->deleteJson("/api/iam/access-scope-types/{$scopeType->id}")
            ->assertForbidden();
    }

    public function test_referenced_access_scope_type_cannot_be_deleted(): void
    {
        $actor = $this->createUser([
            'username' => 'scope-delete-actor',
            'email' => 'scope-delete-actor@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.access_scope_type.destroy', 'DELETE', 'api/iam/access-scope-types/{accessScopeTypeId}');

        $scopeType = $this->createAccessScopeType([
            'code' => 'unit_scope',
            'name' => 'Unit Scope',
        ]);

        $userAccessScope = new IamUserAccessScopes;
        $userAccessScope->user_id = (string) $actor->id;
        $userAccessScope->access_scope_type_id = (string) $scopeType->id;
        $userAccessScope->scope_value = 'unit-1';
        $userAccessScope->save();

        $response = $this->actingAs($actor, 'api')
            ->deleteJson("/api/iam/access-scope-types/{$scopeType->id}");

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_access_scope_type_can_be_deactivated(): void
    {
        $actor = $this->createUser([
            'username' => 'scope-deactivate',
            'email' => 'scope-deactivate@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.access_scope_type.deactivate', 'POST', 'api/iam/access-scope-types/{accessScopeTypeId}/deactivate');

        $scopeType = $this->createAccessScopeType([
            'code' => 'owner_scope',
            'name' => 'Owner Scope',
            'status' => 'active',
        ]);

        $this->actingAs($actor, 'api')
            ->postJson("/api/iam/access-scope-types/{$scopeType->id}/deactivate")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'inactive');
    }

    public function test_access_scope_type_management_requires_permission(): void
    {
        $actor = $this->createUser([
            'username' => 'scope-no-permission',
            'email' => 'scope-no-permission@example.test',
        ]);

        $this->ensureRoutePermissionExists('iam.access_scope_type.store', 'POST', 'api/iam/access-scope-types');

        $response = $this->actingAs($actor, 'api')->postJson('/api/iam/access-scope-types', [
            'code' => 'program_scope',
            'name' => 'Program Scope',
        ]);

        $response->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::FORBIDDEN->value);
    }

    public function test_access_scope_type_validation_failure_returns_standard_validation_error(): void
    {
        $actor = $this->createUser([
            'username' => 'scope-validator',
            'email' => 'scope-validator@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.access_scope_type.store', 'POST', 'api/iam/access-scope-types');

        $response = $this->actingAs($actor, 'api')->postJson('/api/iam/access-scope-types', [
            'code' => 'INVALID CODE',
            'name' => 'Invalid Scope',
            'status' => 'archived',
            'is_system' => true,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::VALIDATION_ERROR->value);
    }

    private function hasManagementRoutes(): bool
    {
        $expected = [
            ['GET', 'api/iam/access-scope-types'],
            ['GET', 'api/iam/access-scope-types/{accessScopeTypeId}'],
            ['POST', 'api/iam/access-scope-types'],
            ['PUT', 'api/iam/access-scope-types/{accessScopeTypeId}'],
            ['DELETE', 'api/iam/access-scope-types/{accessScopeTypeId}'],
            ['POST', 'api/iam/access-scope-types/{accessScopeTypeId}/activate'],
            ['POST', 'api/iam/access-scope-types/{accessScopeTypeId}/deactivate'],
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
            if (! $route instanceof Route) {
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

    private function createAccessScopeType(array $attributes = []): IamAccessScopeTypes
    {
        $scopeType = new IamAccessScopeTypes;
        $scopeType->id = (string) ($attributes['id'] ?? Str::uuid());
        $scopeType->code = (string) ($attributes['code'] ?? 'scope_'.Str::lower(Str::random(8)));
        $scopeType->name = (string) ($attributes['name'] ?? 'Scope Type');
        $scopeType->description = $attributes['description'] ?? null;
        $scopeType->status = (string) ($attributes['status'] ?? 'active');
        $scopeType->is_system = (bool) ($attributes['is_system'] ?? false);
        $scopeType->sort_order = (int) ($attributes['sort_order'] ?? 0);
        $scopeType->metadata = $attributes['metadata'] ?? [];
        $scopeType->save();

        return $scopeType;
    }

    private function createRole(array $attributes = []): IamRoles
    {
        $role = new IamRoles;
        $role->id = (string) ($attributes['id'] ?? Str::uuid());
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

    private function grantRoutePermission(IamUsers $user, string $permissionCode, string $method, string $uriPattern): void
    {
        $permission = IamPermissions::query()->firstOrCreate(
            ['code' => $permissionCode],
            [
                'id' => (string) Str::uuid(),
                'name' => ucwords(str_replace(['iam.', '_', '.'], ['', ' ', ' '], $permissionCode)),
                'description' => 'Generated permission for access scope type test.',
                'module' => 'iam',
                'category' => 'access-scope-type',
                'status' => 'active',
                'is_system' => false,
                'is_assignable' => true,
                'metadata' => [],
            ]
        );

        $this->ensureRoutePermissionExists($permissionCode, $method, $uriPattern, $permission);

        $role = $this->createRole([
            'code' => 'role-'.Str::lower(Str::random(8)),
            'name' => 'Access Scope Type Test Role',
        ]);

        $userRole = IamUserRoles::query()
            ->where('user_id', (string) $user->id)
            ->where('role_id', (string) $role->id)
            ->first();

        if (! $userRole instanceof IamUserRoles) {
            $userRole = new IamUserRoles;
            $userRole->user_id = (string) $user->id;
            $userRole->role_id = (string) $role->id;
            $userRole->save();
        }

        IamRolePermissions::query()->firstOrCreate([
            'role_id' => (string) $role->id,
            'permission_id' => (string) $permission->id,
        ]);
    }

    private function ensureRoutePermissionExists(
        string $permissionCode,
        string $method,
        string $uriPattern,
        ?IamPermissions $permission = null,
    ): void {
        $permission ??= IamPermissions::query()->firstOrCreate(
            ['code' => $permissionCode],
            [
                'id' => (string) Str::uuid(),
                'name' => ucwords(str_replace(['iam.', '_', '.'], ['', ' ', ' '], $permissionCode)),
                'description' => 'Generated permission for access scope type test.',
                'module' => 'iam',
                'category' => 'access-scope-type',
                'status' => 'active',
                'is_system' => false,
                'is_assignable' => true,
                'metadata' => [],
            ]
        );

        IamRoutesPermissions::query()->updateOrCreate(
            [
                'method' => strtoupper($method),
                'uri_pattern' => $uriPattern,
            ],
            [
                'permission_id' => (string) $permission->id,
            ]
        );
    }
}
