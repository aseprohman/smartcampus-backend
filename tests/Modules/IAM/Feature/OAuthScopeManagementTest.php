<?php

namespace Tests\Modules\IAM\Feature;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Infrastructure\Eloquent\IamAuditEvents;
use App\Modules\IAM\Infrastructure\Eloquent\IamOauthClientScopes;
use App\Modules\IAM\Infrastructure\Eloquent\IamOauthScopes;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;

final class OAuthScopeManagementTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->hasManagementRoutes()) {
            $this->markTestSkipped('OAuth scope CRUD/lifecycle routes are not registered yet.');
        }
    }

    public function test_create_oauth_scope_persists_row_and_writes_audit_event(): void
    {
        $actor = $this->createUser([
            'username' => 'oauth-scope-creator',
            'email' => 'oauth-scope-creator@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.oauth_scope.store', 'POST', 'api/iam/oauth-scopes');

        $response = $this->actingAs($actor, 'api')->postJson('/api/iam/oauth-scopes', [
            'code' => ' IAM.READ ',
            'name' => 'IAM Read',
            'description' => 'Read IAM resources.',
            'status' => 'active',
            'is_default' => false,
            'metadata' => ['type' => 'system'],
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.code', 'iam.read')
            ->assertJsonPath('data.name', 'IAM Read');

        $scope = IamOauthScopes::query()->where('code', 'iam.read')->firstOrFail();
        $latestAudit = IamAuditEvents::query()->latest('created_at')->firstOrFail();
        self::assertSame((string) $scope->id, (string) $latestAudit->entity_id);
    }

    public function test_update_and_show_oauth_scope_return_latest_state(): void
    {
        $actor = $this->createUser([
            'username' => 'oauth-scope-editor',
            'email' => 'oauth-scope-editor@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.oauth_scope.update', 'PUT', 'api/iam/oauth-scopes/{oauthScopeId}');
        $this->grantRoutePermission($actor, 'iam.oauth_scope.show', 'GET', 'api/iam/oauth-scopes/{oauthScopeId}');
        $this->grantRoutePermission($actor, 'iam.oauth_scope.index', 'GET', 'api/iam/oauth-scopes');

        $scope = $this->createOAuthScope([
            'code' => 'profile.read',
            'name' => 'Profile Read',
            'status' => 'inactive',
        ]);

        $this->actingAs($actor, 'api')->putJson("/api/iam/oauth-scopes/{$scope->id}", [
            'name' => 'Profile Read Updated',
            'status' => 'active',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Profile Read Updated');

        $this->actingAs($actor, 'api')
            ->getJson("/api/iam/oauth-scopes/{$scope->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'active');

        $this->actingAs($actor, 'api')
            ->getJson('/api/iam/oauth-scopes?per_page=100')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $scope->id,
                'code' => 'profile.read',
                'name' => 'Profile Read Updated',
            ]);
    }

    public function test_system_oauth_scope_cannot_be_updated_or_deleted(): void
    {
        $this->disablePermissionMiddleware();

        $actor = $this->createUser([
            'username' => 'oauth-scope-system',
            'email' => 'oauth-scope-system@example.test',
        ]);
        $scope = $this->createOAuthScope([
            'code' => 'openid',
            'name' => 'OpenID',
            'is_system' => true,
        ]);

        $this->actingAs($actor, 'api')
            ->putJson("/api/iam/oauth-scopes/{$scope->id}", [
                'name' => 'Renamed OpenID',
            ])
            ->assertForbidden();

        $this->actingAs($actor, 'api')
            ->deleteJson("/api/iam/oauth-scopes/{$scope->id}")
            ->assertForbidden();
    }

    public function test_assigned_oauth_scope_cannot_be_deleted(): void
    {
        $actor = $this->createUser([
            'username' => 'oauth-scope-delete',
            'email' => 'oauth-scope-delete@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.oauth_scope.destroy', 'DELETE', 'api/iam/oauth-scopes/{oauthScopeId}');

        $scope = $this->createOAuthScope([
            'code' => 'offline_access',
            'name' => 'Offline Access',
        ]);
        $client = $this->createClient([
            'client_id' => 'oauth-scope-client',
            'name' => 'OAuth Scope Client',
        ]);

        $pivot = new IamOauthClientScopes;
        $pivot->oauth_client_id = (string) $client->id;
        $pivot->oauth_scope_id = (string) $scope->id;
        $pivot->save();

        $this->actingAs($actor, 'api')
            ->deleteJson("/api/iam/oauth-scopes/{$scope->id}")
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_oauth_scope_can_be_deactivated(): void
    {
        $actor = $this->createUser([
            'username' => 'oauth-scope-deactivate',
            'email' => 'oauth-scope-deactivate@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.oauth_scope.deactivate', 'POST', 'api/iam/oauth-scopes/{oauthScopeId}/deactivate');

        $scope = $this->createOAuthScope([
            'code' => 'iam.write',
            'name' => 'IAM Write',
            'status' => 'active',
        ]);

        $this->actingAs($actor, 'api')
            ->postJson("/api/iam/oauth-scopes/{$scope->id}/deactivate")
            ->assertOk()
            ->assertJsonPath('data.status', 'inactive');
    }

    public function test_oauth_scope_management_requires_permission(): void
    {
        $actor = $this->createUser([
            'username' => 'oauth-scope-no-perm',
            'email' => 'oauth-scope-no-perm@example.test',
        ]);

        $this->ensureRoutePermissionExists('iam.oauth_scope.store', 'POST', 'api/iam/oauth-scopes');

        $this->actingAs($actor, 'api')->postJson('/api/iam/oauth-scopes', [
            'code' => 'profile.write',
            'name' => 'Profile Write',
        ])->assertForbidden()
            ->assertJsonPath('code', ErrorCode::FORBIDDEN->value);
    }

    public function test_oauth_scope_validation_failure_returns_standard_validation_error(): void
    {
        $actor = $this->createUser([
            'username' => 'oauth-scope-validator',
            'email' => 'oauth-scope-validator@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.oauth_scope.store', 'POST', 'api/iam/oauth-scopes');

        $this->actingAs($actor, 'api')->postJson('/api/iam/oauth-scopes', [
            'code' => 'INVALID CODE',
            'name' => 'Invalid Scope',
            'status' => 'archived',
            'is_system' => true,
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::VALIDATION_ERROR->value);
    }

    private function hasManagementRoutes(): bool
    {
        $expected = [
            ['GET', 'api/iam/oauth-scopes'],
            ['GET', 'api/iam/oauth-scopes/{oauthScopeId}'],
            ['POST', 'api/iam/oauth-scopes'],
            ['PUT', 'api/iam/oauth-scopes/{oauthScopeId}'],
            ['DELETE', 'api/iam/oauth-scopes/{oauthScopeId}'],
            ['POST', 'api/iam/oauth-scopes/{oauthScopeId}/activate'],
            ['POST', 'api/iam/oauth-scopes/{oauthScopeId}/deactivate'],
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

    private function createOAuthScope(array $attributes = []): IamOauthScopes
    {
        $scope = new IamOauthScopes;
        $scope->id = (string) ($attributes['id'] ?? Str::uuid());
        $scope->code = (string) ($attributes['code'] ?? 'scope.'.Str::lower(Str::random(8)));
        $scope->name = (string) ($attributes['name'] ?? 'OAuth Scope');
        $scope->description = $attributes['description'] ?? null;
        $scope->status = (string) ($attributes['status'] ?? 'active');
        $scope->is_default = (bool) ($attributes['is_default'] ?? false);
        $scope->is_system = (bool) ($attributes['is_system'] ?? false);
        $scope->metadata = $attributes['metadata'] ?? [];
        $scope->save();

        return $scope;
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
                'description' => 'Generated permission for OAuth scope test.',
                'module' => 'iam',
                'category' => 'oauth-scope',
                'status' => 'active',
                'is_system' => false,
                'is_assignable' => true,
                'metadata' => [],
            ]
        );

        $this->ensureRoutePermissionExists($permissionCode, $method, $uriPattern, $permission);

        $role = $this->createRole([
            'code' => 'role-'.Str::lower(Str::random(8)),
            'name' => 'OAuth Scope Test Role',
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
                'description' => 'Generated permission for OAuth scope test.',
                'module' => 'iam',
                'category' => 'oauth-scope',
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
