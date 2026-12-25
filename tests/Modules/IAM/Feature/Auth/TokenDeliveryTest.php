<?php

namespace Tests\Modules\IAM\Feature\Auth;

use App\Modules\IAM\Infrastructure\Eloquent\IamAuditEvents;
use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;
use App\Modules\IAM\Infrastructure\Eloquent\IamLinkedIdentities;
use App\Modules\IAM\Application\Services\SsoProviderService;
use App\Modules\IAM\Infrastructure\Eloquent\IamSecurityEvents;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class TokenDeliveryTest extends IamFeatureTestCase
{
    public function test_login_response_keeps_tokens_inside_data_and_redacts_event_metadata(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'delivery-login',
            'email' => 'delivery-login@example.test',
        ]);

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'password' => 'Secret123!',
            'platform' => 'SPA',
            'device_name' => ' Browser Session ',
        ], [
            'X-Request-Id' => 'aaaa1111-1111-1111-1111-111111111111',
        ]);

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertJsonPath('data.status', 'authenticated')
            ->assertJsonPath('data.session.device_name', 'Browser Session')
            ->assertJsonPath('meta.correlation_id', 'aaaa1111-1111-1111-1111-111111111111')
            ->assertJsonMissingPath('meta.access_token')
            ->assertJsonMissingPath('meta.refresh_token');

        $accessToken = (string) $response->json('data.access_token');
        $refreshToken = (string) $response->json('data.refresh_token');

        self::assertNotSame('', $accessToken);
        self::assertNotSame('', $refreshToken);
        self::assertStringNotContainsString($accessToken, (string) $response->json('message'));
        self::assertStringNotContainsString($refreshToken, json_encode($response->json('meta')) ?: '');

        $auditEvent = IamAuditEvents::query()->latest('created_at')->firstOrFail();
        $securityEvent = IamSecurityEvents::query()->latest('created_at')->firstOrFail();

        self::assertSame('auth.login', $auditEvent->action);
        self::assertSame('login', $securityEvent->event_type);
        self::assertSame('success', $securityEvent->action);
        self::assertStringNotContainsString($accessToken, json_encode($auditEvent->metadata) ?: '');
        self::assertStringNotContainsString($refreshToken, json_encode($auditEvent->metadata) ?: '');
        self::assertStringNotContainsString($accessToken, json_encode($securityEvent->metadata) ?: '');
        self::assertStringNotContainsString($refreshToken, json_encode($securityEvent->metadata) ?: '');
    }

    public function test_refresh_response_matches_canonical_auth_shape_without_session_or_token_ids(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'delivery-refresh',
            'email' => 'delivery-refresh@example.test',
        ]);

        $loginResponse = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'password' => 'Secret123!',
        ]);
        $loginResponse->assertOk();

        $response = $this->postJson('/api/iam/auth/refresh', [
            'refresh_token' => $loginResponse->json('data.refresh_token'),
            'device_name' => 'Browser Session',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'authenticated')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.session', null)
            ->assertJsonPath('data.challenge', null)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonMissingPath('data.family_id')
            ->assertJsonMissingPath('data.access_token_id')
            ->assertJsonMissingPath('data.refresh_token_id')
            ->assertJsonMissingPath('data.permissions')
            ->assertJsonMissingPath('data.roles')
            ->assertJsonMissingPath('data.scopes');
    }

    public function test_sso_callback_does_not_put_tokens_in_query_location_or_cookie_headers(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'delivery-sso',
            'email' => 'delivery-sso@example.test',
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
        $linkedIdentity->provider_subject = 'google-subject-delivery';
        $linkedIdentity->provider_email = 'delivery-sso@example.test';
        $linkedIdentity->provider_username = 'delivery-sso';
        $linkedIdentity->save();

        $state = 'delivery-sso-state';
        Cache::put(app(SsoProviderService::class)->stateCacheKey($state), [
            'provider_id' => (string) $provider->id,
            'provider_code' => 'google',
            'nonce_hash' => hash('sha256', 'nonce-delivery'),
            'code_verifier_encrypted' => Crypt::encryptString('verifier-delivery'),
            'redirect_uri' => 'https://spa.example.test/auth/callback',
            'return_url' => 'superapp://auth/return',
            'client_id' => null,
            'platform' => 'mobile',
            'device_name' => 'Pixel',
            'correlation_id' => 'bbbb2222-2222-2222-2222-222222222222',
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
                    'sub' => 'google-subject-delivery',
                    'email' => 'delivery-sso@example.test',
                    'email_verified' => true,
                    'name' => 'Delivery SSO',
                    'preferred_username' => 'delivery-sso',
                    'nonce' => 'nonce-delivery',
                ]),
            ], 200),
        ]);

        $response = $this->getJson("/api/iam/sso/google/callback?state={$state}&code=provider-code", [
            'X-Request-Id' => 'bbbb2222-2222-2222-2222-222222222222',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'authenticated')
            ->assertJsonPath('data.return_url', 'superapp://auth/return');

        self::assertFalse($response->headers->has('Location'));
        self::assertFalse($response->headers->has('Set-Cookie'));
        self::assertStringNotContainsString('access_token=', json_encode($response->json()) ?: '');
        self::assertStringNotContainsString('refresh_token=', json_encode($response->json()) ?: '');
    }

    public function test_logout_and_revoke_routes_require_authentication(): void
    {
        $this->postJson('/api/iam/auth/logout')->assertStatus(401);
        $this->postJson('/api/iam/oauth/tokens/revoke', [
            'token' => 'plain-token-value',
        ])->assertStatus(401);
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
