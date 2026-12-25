<?php

namespace Tests\Modules\IAM\Feature;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Infrastructure\Eloquent\IamAuditEvents;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class UserPermissionManagementTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->hasManagementRoutes()) {
            $this->markTestSkipped('Direct user permission management routes are not registered yet.');
        }
    }

    public function test_replace_user_permissions_persists_rows_invalidates_cache_and_writes_audit_event(): void
    {
        $actor = $this->createUser([
            'username' => 'permission-manager',
            'email' => 'permission-manager@example.test',
        ]);
        $target = $this->createUser([
            'username' => 'permission-target',
            'email' => 'permission-target@example.test',
        ]);
        $allowPermission = $this->createPermission([
            'code' => 'iam.feature.allow',
            'name' => 'Allow Feature',
        ]);
        $denyPermission = $this->createPermission([
            'code' => 'iam.feature.deny',
            'name' => 'Deny Feature',
        ]);

        $this->grantRoutePermission($actor, 'iam.user.permissions.replace', 'PUT', 'api/iam/users/{userId}/permissions');
        $this->grantRoutePermission($actor, 'iam.user.permissions.view', 'GET', 'api/iam/users/{userId}/permissions');

        $cache = app(IamCacheService::class);
        $staleKey = $cache->effectivePermissionCacheKey((string) $target->id, $allowPermission->code);
        Cache::put($staleKey, true, now()->addMinutes(5));
        $auditCountBefore = IamAuditEvents::query()->count();

        $response = $this->actingAs($actor, 'api')->putJson("/api/iam/users/{$target->id}/permissions", [
            'permissions' => [
                [
                    'permission_id' => (string) $allowPermission->id,
                    'is_allowed' => true,
                ],
                [
                    'permission_id' => (string) $denyPermission->id,
                    'is_allowed' => false,
                ],
            ],
        ], [
            'X-Request-Id' => '91919191-9191-9191-9191-919191919191',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', (string) $target->id);

        $target->refresh();
        $target->load('directPermissions');

        self::assertCount(2, $target->directPermissions);
        self::assertSame($auditCountBefore + 1, IamAuditEvents::query()->count());
        self::assertTrue((bool) $target->directPermissions->firstWhere('code', 'iam.feature.allow')?->pivot?->is_allowed);
        self::assertFalse((bool) $target->directPermissions->firstWhere('code', 'iam.feature.deny')?->pivot?->is_allowed);

        $freshKey = $cache->effectivePermissionCacheKey((string) $target->id, $allowPermission->code);
        self::assertNotSame($staleKey, $freshKey);
        self::assertTrue(Cache::has($staleKey));

        $latestAudit = IamAuditEvents::query()->latest('created_at')->firstOrFail();
        self::assertSame((string) $actor->id, (string) $latestAudit->actor_id);
        self::assertSame((string) $target->id, (string) $latestAudit->entity_id);
    }

    public function test_index_user_permissions_returns_direct_permissions(): void
    {
        $actor = $this->createUser([
            'username' => 'permission-viewer',
            'email' => 'permission-viewer@example.test',
        ]);
        $target = $this->createUser([
            'username' => 'permission-view-target',
            'email' => 'permission-view-target@example.test',
        ]);
        $permission = $this->createPermission([
            'code' => 'iam.feature.view',
            'name' => 'View Feature',
        ]);

        $userPermission = new IamUserPermissions;
        $userPermission->user_id = (string) $target->id;
        $userPermission->permission_id = (string) $permission->id;
        $userPermission->is_allowed = true;
        $userPermission->save();

        $this->grantRoutePermission($actor, 'iam.user.permissions.view', 'GET', 'api/iam/users/{userId}/permissions');

        $this->actingAs($actor, 'api')
            ->getJson("/api/iam/users/{$target->id}/permissions")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment([
                'id' => (int) $permission->id,
                'route_codes' => ['iam.feature.view'],
                'is_allowed' => true,
            ]);
    }

    public function test_duplicate_direct_permission_payload_returns_validation_error(): void
    {
        $actor = $this->createUser([
            'username' => 'permission-validator',
            'email' => 'permission-validator@example.test',
        ]);
        $target = $this->createUser([
            'username' => 'permission-validator-target',
            'email' => 'permission-validator-target@example.test',
        ]);
        $permission = $this->createPermission([
            'code' => 'iam.feature.duplicate',
            'name' => 'Duplicate Feature',
        ]);

        $this->grantRoutePermission($actor, 'iam.user.permissions.replace', 'PUT', 'api/iam/users/{userId}/permissions');

        $response = $this->actingAs($actor, 'api')->putJson("/api/iam/users/{$target->id}/permissions", [
            'permissions' => [
                [
                    'permission_id' => (string) $permission->id,
                    'is_allowed' => true,
                ],
                [
                    'permission_id' => (string) $permission->id,
                    'is_allowed' => false,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::VALIDATION_ERROR->value);
    }

    public function test_non_assignable_permission_is_rejected(): void
    {
        $actor = $this->createUser([
            'username' => 'permission-assign-actor',
            'email' => 'permission-assign-actor@example.test',
        ]);
        $target = $this->createUser([
            'username' => 'permission-assign-target',
            'email' => 'permission-assign-target@example.test',
        ]);
        $permission = $this->createPermission([
            'code' => 'iam.feature.nonassignable',
            'name' => 'Non Assignable Feature',
            'is_assignable' => false,
        ]);

        $this->grantRoutePermission($actor, 'iam.user.permissions.replace', 'PUT', 'api/iam/users/{userId}/permissions');

        $response = $this->actingAs($actor, 'api')->putJson("/api/iam/users/{$target->id}/permissions", [
            'permissions' => [
                [
                    'permission_id' => (string) $permission->id,
                    'is_allowed' => true,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'This permission is not assignable.')
            ->assertJsonPath('code', 'PERMISSION_NOT_ASSIGNABLE');
    }

    public function test_user_permission_management_requires_permission(): void
    {
        $actor = $this->createUser([
            'username' => 'permission-no-access',
            'email' => 'permission-no-access@example.test',
        ]);
        $target = $this->createUser([
            'username' => 'permission-no-access-target',
            'email' => 'permission-no-access-target@example.test',
        ]);
        $permission = $this->createPermission([
            'code' => 'iam.feature.protected',
            'name' => 'Protected Feature',
        ]);

        $this->ensureRoutePermissionExists('iam.user.permissions.replace', 'PUT', 'api/iam/users/{userId}/permissions');

        $response = $this->actingAs($actor, 'api')->putJson("/api/iam/users/{$target->id}/permissions", [
            'permissions' => [
                [
                    'permission_id' => (string) $permission->id,
                    'is_allowed' => true,
                ],
            ],
        ]);

        $response->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::FORBIDDEN->value);
    }

    private function hasManagementRoutes(): bool
    {
        $expected = [
            ['GET', 'api/iam/users/{userId}/permissions'],
            ['PUT', 'api/iam/users/{userId}/permissions'],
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
            ->whereHas('route', static function ($query) use ($method, $uriPattern): void {
                $query
                    ->where('method', strtoupper($method))
                    ->where('uri_pattern', $uriPattern);
            })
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
