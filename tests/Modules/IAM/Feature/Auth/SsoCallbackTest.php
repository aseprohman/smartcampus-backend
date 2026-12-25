<?php

namespace Tests\Modules\IAM\Feature\Auth;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Services\SsoProviderService;
use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;
use App\Modules\IAM\Infrastructure\Eloquent\IamLinkedIdentities;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class SsoCallbackTest extends IamFeatureTestCase
{
    public function test_sso_callback_logs_in_existing_linked_identity_and_issues_passport_tokens(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'sso-linked',
            'email' => 'linked@example.test',
            'email_verified_at' => now(),
        ]);
        $provider = $this->createIdentityProvider([
            'code' => 'google',
            'status' => 'active',
            'issuer_url' => 'https://accounts.google.com',
            'authorization_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token_url' => 'https://oauth2.googleapis.com/token',
            'userinfo_url' => 'https://openidconnect.googleapis.com/v1/userinfo',
            'client_id' => 'google-client-id',
            'client_secret_encrypted' => Crypt::encryptString('google-secret'),
        ]);

        $linkedIdentity = new IamLinkedIdentities;
        $linkedIdentity->user_id = (string) $user->id;
        $linkedIdentity->identity_provider_id = (string) $provider->id;
        $linkedIdentity->provider_subject = 'google-subject-123';
        $linkedIdentity->provider_email = 'linked@example.test';
        $linkedIdentity->provider_username = 'linked-user';
        $linkedIdentity->save();

        $state = 'sso-state-success';
        Cache::put(app(SsoProviderService::class)->stateCacheKey($state), [
            'provider_id' => (string) $provider->id,
            'provider_code' => 'google',
            'nonce_hash' => hash('sha256', 'nonce-123'),
            'code_verifier_encrypted' => Crypt::encryptString('verifier-123'),
            'redirect_uri' => 'https://spa.example.test/auth/callback',
            'return_url' => 'https://spa.example.test/return',
            'client_id' => null,
            'platform' => 'web',
            'device_name' => 'MacBook',
            'correlation_id' => 'c1111111-1111-1111-1111-111111111111',
            'request_fingerprint' => hash('sha256', '127.0.0.1|Symfony'),
            'created_at' => now()->toISOString(),
            'expires_at' => now()->addMinutes(5)->toISOString(),
        ], 600);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'provider-access-token',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
                'id_token' => $this->jwt([
                    'iss' => 'https://accounts.google.com',
                    'aud' => 'google-client-id',
                    'sub' => 'google-subject-123',
                    'email' => 'linked@example.test',
                    'email_verified' => true,
                    'name' => 'Linked User',
                    'preferred_username' => 'linked-user',
                    'nonce' => 'nonce-123',
                ]),
            ], 200),
        ]);

        $response = $this->getJson("/api/iam/sso/google/callback?state={$state}&code=provider-code", [
            'X-Request-Id' => 'c1111111-1111-1111-1111-111111111111',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'authenticated')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.provider.code', 'google')
            ->assertJsonPath('data.return_url', 'https://spa.example.test/return')
            ->assertJsonMissingPath('data.id_token')
            ->assertJsonMissingPath('data.provider_access_token')
            ->assertJsonMissingPath('data.client_secret')
            ->assertJsonMissingPath('data.client_secret_encrypted');

        self::assertIsString($response->json('data.access_token'));
        self::assertIsString($response->json('data.refresh_token'));
        self::assertTrue(Token::query()->where('user_id', $user->id)->exists());
        self::assertTrue(RefreshToken::query()->exists());
        self::assertFalse(Cache::has(app(SsoProviderService::class)->stateCacheKey($state)));
    }

    public function test_mobile_sso_callback_logs_in_existing_linked_identity_and_returns_json_without_redirect_headers(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'sso-mobile-linked',
            'email' => 'mobile-linked@example.test',
            'email_verified_at' => now(),
        ]);
        $provider = $this->createIdentityProvider([
            'code' => 'google',
            'status' => 'active',
            'issuer_url' => 'https://accounts.google.com',
            'authorization_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token_url' => 'https://oauth2.googleapis.com/token',
            'userinfo_url' => 'https://openidconnect.googleapis.com/v1/userinfo',
            'client_id' => 'google-client-id',
            'client_secret_encrypted' => Crypt::encryptString('google-secret'),
        ]);

        $linkedIdentity = new IamLinkedIdentities;
        $linkedIdentity->user_id = (string) $user->id;
        $linkedIdentity->identity_provider_id = (string) $provider->id;
        $linkedIdentity->provider_subject = 'google-subject-mobile';
        $linkedIdentity->provider_email = 'mobile-linked@example.test';
        $linkedIdentity->provider_username = 'mobile-linked';
        $linkedIdentity->save();

        $state = 'sso-state-mobile-success';
        Cache::put(app(SsoProviderService::class)->stateCacheKey($state), [
            'provider_id' => (string) $provider->id,
            'provider_code' => 'google',
            'nonce_hash' => hash('sha256', 'nonce-mobile'),
            'code_verifier_encrypted' => Crypt::encryptString('verifier-mobile'),
            'redirect_uri' => 'superapp://auth/callback',
            'return_url' => 'superapp://auth/return',
            'client_id' => null,
            'platform' => 'mobile',
            'device_name' => 'Pixel',
            'correlation_id' => 'c2222222-2222-2222-2222-222222222222',
            'request_fingerprint' => hash('sha256', '127.0.0.1|Symfony'),
            'created_at' => now()->toISOString(),
            'expires_at' => now()->addMinutes(5)->toISOString(),
        ], 600);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'provider-mobile-access-token',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
                'id_token' => $this->jwt([
                    'iss' => 'https://accounts.google.com',
                    'aud' => 'google-client-id',
                    'sub' => 'google-subject-mobile',
                    'email' => 'mobile-linked@example.test',
                    'email_verified' => true,
                    'name' => 'Mobile Linked User',
                    'preferred_username' => 'mobile-linked',
                    'nonce' => 'nonce-mobile',
                ]),
            ], 200),
        ]);

        $response = $this->postJson('/api/iam/sso/google/callback/mobile', [
            'state' => $state,
            'code' => 'provider-mobile-code',
            'platform' => 'mobile',
            'device_name' => ' Pixel ',
            'return_url' => 'superapp://auth/return',
        ], [
            'X-Request-Id' => 'c2222222-2222-2222-2222-222222222222',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'authenticated')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.provider.code', 'google')
            ->assertJsonPath('data.return_url', 'superapp://auth/return')
            ->assertJsonPath('meta.correlation_id', 'c2222222-2222-2222-2222-222222222222')
            ->assertJsonMissingPath('data.id_token')
            ->assertJsonMissingPath('data.provider_access_token')
            ->assertJsonMissingPath('data.client_secret')
            ->assertJsonMissingPath('data.client_secret_encrypted');

        self::assertFalse($response->headers->has('Location'));
        self::assertFalse($response->headers->has('Set-Cookie'));
        self::assertTrue(Token::query()->where('user_id', $user->id)->exists());
        self::assertTrue(RefreshToken::query()->exists());
        self::assertFalse(Cache::has(app(SsoProviderService::class)->stateCacheKey($state)));
    }

    public function test_sso_callback_rejects_replayed_state(): void
    {
        $provider = $this->createIdentityProvider([
            'code' => 'google',
            'status' => 'active',
        ]);

        $state = 'sso-state-replay';
        $key = app(SsoProviderService::class)->stateCacheKey($state);
        Cache::put($key, [
            'provider_id' => (string) $provider->id,
            'provider_code' => 'google',
            'nonce_hash' => hash('sha256', 'nonce-123'),
            'code_verifier_encrypted' => Crypt::encryptString('verifier-123'),
            'redirect_uri' => 'https://spa.example.test/auth/callback',
            'created_at' => now()->toISOString(),
            'expires_at' => now()->addMinutes(5)->toISOString(),
        ], 600);

        Http::fake([
            '*' => Http::response([
                'access_token' => 'provider-access-token',
                'id_token' => $this->jwt([
                    'iss' => 'https://accounts.google.com',
                    'aud' => 'google-client-id',
                    'sub' => 'replay-subject',
                    'nonce' => 'nonce-123',
                ]),
            ], 200),
        ]);

        $this->getJson("/api/iam/sso/google/callback?state={$state}&code=provider-code");

        $response = $this->getJson("/api/iam/sso/google/callback?state={$state}&code=provider-code");

        $response->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'SSO state is not valid.')
            ->assertJsonPath('code', ErrorCode::UNAUTHENTICATED->value);
    }

    public function test_sso_callback_returns_controlled_response_for_provider_error(): void
    {
        $this->createIdentityProvider([
            'code' => 'google',
            'status' => 'active',
        ]);

        $response = $this->getJson('/api/iam/sso/google/callback?state=provider-error-state&error=access_denied&error_description=User%20denied');

        $response->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'SSO provider returned an error.')
            ->assertJsonPath('code', ErrorCode::UNAUTHENTICATED->value)
            ->assertJsonMissingPath('trace');
    }

    public function test_sso_callback_rejects_account_not_linked_when_auto_link_is_disabled(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $provider = $this->createIdentityProvider([
            'code' => 'google',
            'status' => 'active',
            'issuer_url' => 'https://accounts.google.com',
            'token_url' => 'https://oauth2.googleapis.com/token',
            'client_id' => 'google-client-id',
            'client_secret_encrypted' => Crypt::encryptString('google-secret'),
            'metadata' => [
                'link_by_verified_email' => false,
                'auto_provision_enabled' => false,
            ],
        ]);

        $state = 'sso-state-unlinked';
        Cache::put(app(SsoProviderService::class)->stateCacheKey($state), [
            'provider_id' => (string) $provider->id,
            'provider_code' => 'google',
            'nonce_hash' => hash('sha256', 'nonce-789'),
            'code_verifier_encrypted' => Crypt::encryptString('verifier-789'),
            'redirect_uri' => 'https://spa.example.test/auth/callback',
            'created_at' => now()->toISOString(),
            'expires_at' => now()->addMinutes(5)->toISOString(),
        ], 600);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'provider-access-token',
                'id_token' => $this->jwt([
                    'iss' => 'https://accounts.google.com',
                    'aud' => 'google-client-id',
                    'sub' => 'new-subject',
                    'email' => 'new@example.test',
                    'email_verified' => true,
                    'nonce' => 'nonce-789',
                ]),
            ], 200),
        ]);

        $response = $this->getJson("/api/iam/sso/google/callback?state={$state}&code=provider-code");

        $response->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'SSO account is not linked.')
            ->assertJsonPath('code', ErrorCode::CONFLICT->value);
    }

    private function createIdentityProvider(array $attributes = []): IamIdentityProviders
    {
        $provider = new IamIdentityProviders;
        $provider->id = (string) ($attributes['id'] ?? Str::uuid());
        $provider->code = (string) ($attributes['code'] ?? 'google');
        $provider->name = (string) ($attributes['name'] ?? 'Google');
        $provider->type = (string) ($attributes['type'] ?? 'oidc');
        $provider->status = (string) ($attributes['status'] ?? 'active');
        $provider->issuer_url = $attributes['issuer_url'] ?? 'https://accounts.google.com';
        $provider->authorization_url = $attributes['authorization_url'] ?? 'https://accounts.google.com/o/oauth2/v2/auth';
        $provider->token_url = $attributes['token_url'] ?? 'https://oauth2.googleapis.com/token';
        $provider->userinfo_url = $attributes['userinfo_url'] ?? 'https://openidconnect.googleapis.com/v1/userinfo';
        $provider->jwks_url = $attributes['jwks_url'] ?? 'https://www.googleapis.com/oauth2/v3/certs';
        $provider->client_id = $attributes['client_id'] ?? 'google-client-id';
        $provider->client_secret_encrypted = $attributes['client_secret_encrypted'] ?? Crypt::encryptString('secret');
        $provider->scopes = $attributes['scopes'] ?? ['openid', 'email', 'profile'];
        $provider->attribute_mapping = $attributes['attribute_mapping'] ?? [];
        $provider->metadata = $attributes['metadata'] ?? [];
        $provider->save();

        return $provider;
    }

    private function jwt(array $payload): string
    {
        $header = rtrim(strtr(base64_encode(json_encode(['alg' => 'none', 'typ' => 'JWT']) ?: ''), '+/', '-_'), '=');
        $body = rtrim(strtr(base64_encode(json_encode($payload) ?: ''), '+/', '-_'), '=');

        return $header.'.'.$body.'.signature';
    }
}
