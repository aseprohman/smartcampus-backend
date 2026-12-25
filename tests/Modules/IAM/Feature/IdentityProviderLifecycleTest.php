<?php

namespace Tests\Modules\IAM\Feature;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Infrastructure\Eloquent\IamAuditEvents;
use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;
use App\Modules\IAM\Infrastructure\Eloquent\IamLinkedIdentities;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

final class IdentityProviderLifecycleTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->hasManagementRoutes()) {
            $this->markTestSkipped('Identity provider lifecycle routes are not registered yet.');
        }
    }

    public function test_identity_provider_can_be_deleted_and_restored_as_disabled(): void
    {
        $actor = $this->createUser([
            'username' => 'idp-lifecycle',
            'email' => 'idp-lifecycle@example.test',
        ]);
        $provider = $this->createIdentityProvider([
            'status' => 'active',
        ]);
        $this->grantRoutePermission($actor, 'iam.identity_provider.destroy', 'DELETE', 'api/iam/identity-providers/{id}');
        $this->grantRoutePermission($actor, 'iam.identity_provider.restore', 'POST', 'api/iam/identity-providers/{id}/restore');
        $auditCountBefore = IamAuditEvents::query()->count();

        $this->actingAs($actor, 'api')
            ->deleteJson("/api/iam/identity-providers/{$provider->id}", [
                'reason' => 'retire provider',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'disabled')
            ->assertJsonPath('data.deleted_at', fn ($value) => $value !== null)
            ->assertJsonMissingPath('data.client_secret_encrypted');

        $deleted = IamIdentityProviders::query()->withTrashed()->findOrFail($provider->id);
        self::assertNotNull($deleted->deleted_at);
        self::assertSame('disabled', $deleted->status);

        $this->actingAs($actor, 'api')
            ->postJson("/api/iam/identity-providers/{$provider->id}/restore", [
                'reason' => 'reopen configuration',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'disabled');

        $restored = IamIdentityProviders::query()->findOrFail($provider->id);
        self::assertNull($restored->deleted_at);
        self::assertSame('disabled', $restored->status);
        self::assertSame($auditCountBefore + 2, IamAuditEvents::query()->count());
    }

    public function test_identity_provider_with_linked_identities_cannot_be_deleted(): void
    {
        $actor = $this->createUser([
            'username' => 'idp-linked-protection',
            'email' => 'idp-linked-protection@example.test',
        ]);
        $user = $this->createUser([
            'username' => 'linked-user',
            'email' => 'linked-user@example.test',
        ]);
        $provider = $this->createIdentityProvider();
        $linked = new IamLinkedIdentities;
        $linked->user_id = (string) $user->id;
        $linked->identity_provider_id = (string) $provider->id;
        $linked->provider_subject = 'subject-123';
        $linked->save();

        $this->grantRoutePermission($actor, 'iam.identity_provider.destroy', 'DELETE', 'api/iam/identity-providers/{id}');

        $response = $this->actingAs($actor, 'api')
            ->deleteJson("/api/iam/identity-providers/{$provider->id}");

        $response->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::CONFLICT->value);
    }

    public function test_identity_provider_lifecycle_requires_permission(): void
    {
        $actor = $this->createUser([
            'username' => 'idp-no-access',
            'email' => 'idp-no-access@example.test',
        ]);
        $provider = $this->createIdentityProvider();
        $this->ensureRoutePermissionExists('iam.identity_provider.destroy', 'DELETE', 'api/iam/identity-providers/{id}');

        $response = $this->actingAs($actor, 'api')
            ->deleteJson("/api/iam/identity-providers/{$provider->id}");

        $response->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::FORBIDDEN->value);
    }

    private function hasManagementRoutes(): bool
    {
        $expected = [
            ['DELETE', 'api/iam/identity-providers/{id}'],
            ['POST', 'api/iam/identity-providers/{id}/restore'],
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

    private function createIdentityProvider(array $attributes = []): IamIdentityProviders
    {
        $provider = new IamIdentityProviders;
        $provider->id = (string) ($attributes['id'] ?? Str::uuid());
        $provider->code = (string) ($attributes['code'] ?? 'idp-'.Str::lower(Str::random(8)));
        $provider->name = (string) ($attributes['name'] ?? 'Identity Provider');
        $provider->type = (string) ($attributes['type'] ?? 'oidc');
        $provider->status = (string) ($attributes['status'] ?? 'disabled');
        $provider->issuer_url = $attributes['issuer_url'] ?? 'https://issuer.example.test';
        $provider->authorization_url = $attributes['authorization_url'] ?? 'https://issuer.example.test/auth';
        $provider->token_url = $attributes['token_url'] ?? 'https://issuer.example.test/token';
        $provider->userinfo_url = $attributes['userinfo_url'] ?? 'https://issuer.example.test/userinfo';
        $provider->jwks_url = $attributes['jwks_url'] ?? 'https://issuer.example.test/jwks';
        $provider->client_id = $attributes['client_id'] ?? 'client-id';
        $provider->client_secret_encrypted = $attributes['client_secret_encrypted'] ?? Crypt::encryptString('secret');
        $provider->scopes = $attributes['scopes'] ?? ['openid', 'profile'];
        $provider->attribute_mapping = $attributes['attribute_mapping'] ?? ['email' => 'email'];
        $provider->metadata = $attributes['metadata'] ?? [];
        $provider->save();

        return $provider;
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
