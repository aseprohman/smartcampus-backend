<?php

namespace Tests\Modules\IAM\Feature;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Domain\Contracts\OAuthClientRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamAuditEvents;
use App\Modules\IAM\Infrastructure\Eloquent\IamOauthAccessTokens;
use App\Modules\IAM\Infrastructure\Eloquent\IamOauthAuthCodes;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use App\Modules\IAM\Infrastructure\Eloquent\IamOauthRefreshTokens;
use App\Modules\IAM\Infrastructure\Eloquent\IamOauthTokenFamilies;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Passport\AuthCode as PassportAuthCode;
use Laravel\Passport\Client as PassportClient;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use Laravel\Passport\RefreshToken as PassportRefreshToken;
use Laravel\Passport\Token as PassportToken;

final class OAuthClientLifecycleTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->hasManagementRoutes()) {
            $this->markTestSkipped('OAuth client lifecycle routes are not registered yet.');
        }
    }

    public function test_oauth_client_can_be_deactivated(): void
    {
        $actor = $this->createUser([
            'username' => 'oauth-client-deactivate',
            'email' => 'oauth-client-deactivate@example.test',
        ]);
        $managed = $this->createManagedOAuthClient();
        $this->grantRoutePermission($actor, 'iam.oauth_client.deactivate', 'POST', 'api/iam/oauth-clients/{id}/deactivate');

        $response = $this->actingAs($actor, 'api')->postJson("/api/iam/oauth-clients/{$managed['client']->id}/deactivate", [
            'reason' => 'security review',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'inactive')
            ->assertJsonMissingPath('data.client_secret');

        $managed['client']->refresh();
        self::assertSame('inactive', $managed['client']->status);
        self::assertTrue((bool) Passport::client()->newQuery()->findOrFail($managed['client']->id)->revoked);
        self::assertNull(app(OAuthClientRepositoryInterface::class)->findActiveByClientId((string) $managed['client']->client_id));
    }

    public function test_oauth_client_can_be_activated(): void
    {
        $actor = $this->createUser([
            'username' => 'oauth-client-activate',
            'email' => 'oauth-client-activate@example.test',
        ]);
        $managed = $this->createManagedOAuthClient([
            'status' => 'inactive',
        ], revokedPassport: true);
        $this->grantRoutePermission($actor, 'iam.oauth_client.activate', 'POST', 'api/iam/oauth-clients/{id}/activate');

        $response = $this->actingAs($actor, 'api')->postJson("/api/iam/oauth-clients/{$managed['client']->id}/activate", [
            'reason' => 're-enable app',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.is_revoked', false);

        $managed['client']->refresh();
        self::assertSame('active', $managed['client']->status);
        self::assertFalse((bool) Passport::client()->newQuery()->findOrFail($managed['client']->id)->revoked);
    }

    public function test_oauth_client_can_be_revoked_and_runtime_artifacts_are_revoked(): void
    {
        $actor = $this->createUser([
            'username' => 'oauth-client-revoke',
            'email' => 'oauth-client-revoke@example.test',
        ]);
        $managed = $this->createManagedOAuthClient();
        $this->seedRuntimeArtifacts($managed['client'], $actor);
        $this->grantRoutePermission($actor, 'iam.oauth_client.revoke', 'POST', 'api/iam/oauth-clients/{id}/revoke');
        $auditCountBefore = IamAuditEvents::query()->count();
        $legacyRuntimeCountsBefore = [
            'access_tokens' => IamOauthAccessTokens::query()->count(),
            'refresh_tokens' => IamOauthRefreshTokens::query()->count(),
            'auth_codes' => IamOauthAuthCodes::query()->count(),
            'token_families' => IamOauthTokenFamilies::query()->count(),
        ];

        $response = $this->actingAs($actor, 'api')->postJson("/api/iam/oauth-clients/{$managed['client']->id}/revoke", [
            'reason' => 'incident response',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'revoked')
            ->assertJsonPath('data.is_revoked', true)
            ->assertJsonMissingPath('data.client_secret');

        $managed['client']->refresh();
        self::assertSame('revoked', $managed['client']->status);
        self::assertNotNull($managed['client']->revoked_at);
        self::assertTrue((bool) Passport::client()->newQuery()->findOrFail($managed['client']->id)->revoked);
        self::assertTrue((bool) PassportToken::query()->findOrFail('cccccccc-cccc-cccc-cccc-cccccccccccc')->revoked);
        self::assertTrue((bool) PassportRefreshToken::query()->findOrFail('eeeeeeee-eeee-eeee-eeee-eeeeeeeeeeee')->revoked);
        self::assertTrue((bool) PassportAuthCode::query()->findOrFail('aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa')->revoked);
        self::assertNull(app(OAuthClientRepositoryInterface::class)->findActiveByClientId((string) $managed['client']->client_id));
        self::assertSame($auditCountBefore + 1, IamAuditEvents::query()->count());
        self::assertSame($legacyRuntimeCountsBefore, [
            'access_tokens' => IamOauthAccessTokens::query()->count(),
            'refresh_tokens' => IamOauthRefreshTokens::query()->count(),
            'auth_codes' => IamOauthAuthCodes::query()->count(),
            'token_families' => IamOauthTokenFamilies::query()->count(),
        ]);
    }

    public function test_oauth_client_can_be_soft_deleted_and_restored_without_clearing_revoked_state(): void
    {
        $actor = $this->createUser([
            'username' => 'oauth-client-restore',
            'email' => 'oauth-client-restore@example.test',
        ]);
        $managed = $this->createManagedOAuthClient([
            'status' => 'revoked',
            'revoked_at' => now()->subMinute(),
        ], revokedPassport: true);
        $this->grantRoutePermission($actor, 'iam.oauth_client.destroy', 'DELETE', 'api/iam/oauth-clients/{id}');
        $this->grantRoutePermission($actor, 'iam.oauth_client.restore', 'POST', 'api/iam/oauth-clients/{id}/restore');

        $this->actingAs($actor, 'api')
            ->deleteJson("/api/iam/oauth-clients/{$managed['client']->id}", [
                'reason' => 'retire app',
            ])
            ->assertOk()
            ->assertJsonPath('data.deleted_at', fn ($value) => $value !== null);

        $deleted = OAuthClient::query()->withTrashed()->findOrFail($managed['client']->id);
        self::assertNotNull($deleted->deleted_at);

        $this->actingAs($actor, 'api')
            ->postJson("/api/iam/oauth-clients/{$managed['client']->id}/restore", [
                'reason' => 'temporary rollback',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'revoked')
            ->assertJsonPath('data.is_revoked', true);

        $restored = OAuthClient::query()->findOrFail($managed['client']->id);
        self::assertNull($restored->deleted_at);
        self::assertNotNull($restored->revoked_at);
        self::assertTrue((bool) Passport::client()->newQuery()->findOrFail($managed['client']->id)->revoked);
    }

    public function test_oauth_client_lifecycle_requires_permission(): void
    {
        $actor = $this->createUser([
            'username' => 'oauth-client-no-access',
            'email' => 'oauth-client-no-access@example.test',
        ]);
        $managed = $this->createManagedOAuthClient();
        $this->ensureRoutePermissionExists('iam.oauth_client.deactivate', 'POST', 'api/iam/oauth-clients/{id}/deactivate');

        $response = $this->actingAs($actor, 'api')->postJson("/api/iam/oauth-clients/{$managed['client']->id}/deactivate");

        $response->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::FORBIDDEN->value);
    }

    private function hasManagementRoutes(): bool
    {
        $expected = [
            ['POST', 'api/iam/oauth-clients/{id}/activate'],
            ['POST', 'api/iam/oauth-clients/{id}/deactivate'],
            ['POST', 'api/iam/oauth-clients/{id}/revoke'],
            ['DELETE', 'api/iam/oauth-clients/{id}'],
            ['POST', 'api/iam/oauth-clients/{id}/restore'],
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

    /**
     * @return array{client: OAuthClient, passport_client: PassportClient, client_secret: string}
     */
    private function createManagedOAuthClient(array $attributes = [], bool $revokedPassport = false): array
    {
        $passportClient = app(ClientRepository::class)->createAuthorizationCodeGrantClient(
            $attributes['name'] ?? 'Managed OAuth Client',
            ['https://example.test/callback'],
            true
        );

        $client = new OAuthClient;
        $client->id = (string) $passportClient->getKey();
        $client->client_id = (string) $passportClient->getKey();
        $client->name = (string) ($attributes['name'] ?? 'Managed OAuth Client');
        $client->description = $attributes['description'] ?? null;
        $client->type = (string) ($attributes['type'] ?? 'web');
        $client->status = (string) ($attributes['status'] ?? 'active');
        $client->grant_types = $attributes['grant_types'] ?? ['authorization_code', 'refresh_token'];
        $client->redirect_uris = $attributes['redirect_uris'] ?? ['https://example.test/callback'];
        $client->allowed_origins = $attributes['allowed_origins'] ?? ['https://example.test'];
        $client->scopes = $attributes['scopes'] ?? ['openid', 'profile'];
        $client->pkce_required = (bool) ($attributes['pkce_required'] ?? false);
        $client->revoked_at = $attributes['revoked_at'] ?? null;
        $client->expires_at = $attributes['expires_at'] ?? null;
        $client->metadata = $attributes['metadata'] ?? [];
        $client->client_secret_hash = Hash::make((string) $passportClient->plainSecret);
        $client->save();

        $passportClient->forceFill(['revoked' => $revokedPassport])->save();

        return [
            'client' => $client,
            'passport_client' => $passportClient,
            'client_secret' => (string) $passportClient->plainSecret,
        ];
    }

    private function seedRuntimeArtifacts(OAuthClient $client, IamUsers $user): void
    {
        PassportAuthCode::query()->insert([
            'id' => 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa',
            'user_id' => $user->id,
            'client_id' => $client->id,
            'scopes' => json_encode([]),
            'revoked' => false,
            'expires_at' => now()->addDay(),
        ]);

        PassportToken::query()->insert([
            'id' => 'cccccccc-cccc-cccc-cccc-cccccccccccc',
            'user_id' => $user->id,
            'client_id' => $client->id,
            'scopes' => json_encode([]),
            'name' => null,
            'revoked' => false,
            'expires_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        PassportRefreshToken::query()->insert([
            'id' => 'eeeeeeee-eeee-eeee-eeee-eeeeeeeeeeee',
            'access_token_id' => 'cccccccc-cccc-cccc-cccc-cccccccccccc',
            'revoked' => false,
            'expires_at' => now()->addDay(),
        ]);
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
