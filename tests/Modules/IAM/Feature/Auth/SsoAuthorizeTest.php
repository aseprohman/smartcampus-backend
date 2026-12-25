<?php

namespace Tests\Modules\IAM\Feature\Auth;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Services\SsoProviderService;
use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class SsoAuthorizeTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::swap(new CacheRepository(new ArrayStore));
    }

    public function test_sso_providers_lists_only_active_providers_without_secret_fields(): void
    {
        $activeProvider = $this->createIdentityProvider([
            'code' => 'google',
            'name' => 'Google Workspace',
            'status' => 'active',
            'client_id' => 'google-client-id',
            'client_secret_encrypted' => Crypt::encryptString('google-secret'),
        ]);

        $this->createIdentityProvider([
            'code' => 'microsoft',
            'name' => 'Microsoft Entra',
            'status' => 'disabled',
            'client_id' => 'microsoft-client-id',
            'client_secret_encrypted' => Crypt::encryptString('microsoft-secret'),
        ]);

        $response = $this->getJson('/api/iam/sso/providers?per_page=50', [
            'X-Request-Id' => '99999999-9999-4999-8999-999999999999',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.correlation_id', '99999999-9999-4999-8999-999999999999')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeProvider->id)
            ->assertJsonPath('data.0.code', 'google')
            ->assertJsonPath('data.0.status', 'active')
            ->assertJsonPath('data.0.has_client_secret', true)
            ->assertJsonMissingPath('data.0.client_secret')
            ->assertJsonMissingPath('data.0.client_secret_hash')
            ->assertJsonMissingPath('data.0.client_secret_encrypted');
    }

    public function test_sso_authorize_start_supports_legacy_redirect_and_new_authorize_routes(): void
    {
        $provider = $this->createIdentityProvider([
            'code' => 'google',
            'name' => 'Google Workspace',
            'type' => 'oidc',
            'status' => 'active',
            'issuer_url' => 'https://accounts.google.com',
            'authorization_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'client_id' => 'google-client-id',
            'client_secret_encrypted' => Crypt::encryptString('google-secret'),
            'scopes' => ['openid', 'email', 'profile'],
            'metadata' => [
                'post_login_redirect' => 'https://spa.example.test/auth/callback',
            ],
        ]);

        if ($this->routeExists('POST', 'api/iam/sso/{providerCode}/authorize')) {
            $response = $this->postJson("/api/iam/sso/{$provider->code}/authorize", [
                'redirect_uri' => 'https://spa.example.test/auth/callback',
                'client_id' => 'frontend-web',
                'device_name' => 'Atlas Tablet',
                'platform' => 'web',
                'return_url' => 'https://spa.example.test/return',
            ], [
                'X-Request-Id' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
            ]);

            $response->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.provider.code', 'google')
                ->assertJsonPath('meta.correlation_id', 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa')
                ->assertJsonMissingPath('data.provider.client_secret_encrypted')
                ->assertJsonMissingPath('data.provider.client_secret_hash')
                ->assertJsonMissingPath('data.provider.client_secret');

            self::assertIsInt($response->json('data.state_expires_in'));
            self::assertGreaterThan(0, (int) $response->json('data.state_expires_in'));

            $authorizationUrl = (string) $response->json('data.authorization_url');
            $parts = parse_url($authorizationUrl);

            self::assertIsArray($parts);
            self::assertSame('https', $parts['scheme'] ?? null);
            self::assertSame('accounts.google.com', $parts['host'] ?? null);

            $query = [];
            parse_str((string) ($parts['query'] ?? ''), $query);

            self::assertSame('code', $query['response_type'] ?? null);
            self::assertSame('google-client-id', $query['client_id'] ?? null);
            self::assertSame('https://spa.example.test/auth/callback', $query['redirect_uri'] ?? null);
            self::assertSame('openid email profile', $query['scope'] ?? null);
            self::assertSame('S256', $query['code_challenge_method'] ?? null);
            self::assertArrayHasKey('state', $query);
            self::assertArrayHasKey('nonce', $query);
            self::assertArrayHasKey('code_challenge', $query);

            $stateKey = app(SsoProviderService::class)->stateCacheKey((string) $query['state']);
            self::assertTrue(Cache::has($stateKey));
            self::assertSame('google', data_get(Cache::get($stateKey), 'provider_code'));
            self::assertSame((string) $provider->id, data_get(Cache::get($stateKey), 'provider_id'));
            self::assertSame('frontend-web', data_get(Cache::get($stateKey), 'client_id'));
            self::assertSame('web', data_get(Cache::get($stateKey), 'platform'));
            self::assertSame('Atlas Tablet', data_get(Cache::get($stateKey), 'device_name'));
            self::assertSame('https://spa.example.test/auth/callback', data_get(Cache::get($stateKey), 'redirect_uri'));

            return;
        }

        $response = $this->postJson('/api/iam/sso/redirect', [
            'provider_code' => 'google',
            'state' => 'legacy-state-token',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.provider.code', 'google')
            ->assertJsonPath('data.state', 'legacy-state-token')
            ->assertJsonPath('data.authorization_url', 'https://accounts.google.com/o/oauth2/v2/auth')
            ->assertJsonPath('data.issuer_url', 'https://accounts.google.com')
            ->assertJsonMissingPath('data.provider.client_secret_encrypted')
            ->assertJsonMissingPath('data.provider.client_secret_hash')
            ->assertJsonMissingPath('data.provider.client_secret');
    }

    public function test_sso_redirect_route_rejects_inactive_provider_with_not_found(): void
    {
        $provider = $this->createIdentityProvider([
            'code' => 'microsoft',
            'name' => 'Microsoft Entra',
            'status' => 'disabled',
            'issuer_url' => 'https://login.microsoftonline.com',
            'authorization_url' => 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize',
            'client_id' => 'microsoft-client-id',
            'client_secret_encrypted' => Crypt::encryptString('microsoft-secret'),
        ]);

        $response = $this->postJson('/api/iam/sso/redirect', [
            'provider_code' => $provider->code,
            'state' => 'inactive-provider-state',
        ]);

        $response->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::NOT_FOUND->value);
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
}
