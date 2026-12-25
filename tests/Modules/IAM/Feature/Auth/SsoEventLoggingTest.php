<?php

namespace Tests\Modules\IAM\Feature\Auth;

use App\Modules\IAM\Infrastructure\Eloquent\IamAuditEvents;
use App\Modules\IAM\Application\Services\SsoProviderService;
use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;
use App\Modules\IAM\Infrastructure\Eloquent\IamLinkedIdentities;
use App\Modules\IAM\Infrastructure\Eloquent\IamSecurityEvents;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class SsoEventLoggingTest extends IamFeatureTestCase
{
    public function test_sso_provider_error_writes_safe_failure_event(): void
    {
        $provider = $this->createIdentityProvider([
            'code' => 'google',
            'status' => 'active',
        ]);

        $this->getJson('/api/iam/sso/google/callback?state=sso-error-state&error=access_denied&error_description=User%20denied', [
            'X-Request-Id' => '20000000-0000-0000-0000-000000000001',
        ])->assertStatus(401);

        $event = IamSecurityEvents::query()
            ->where('event_type', 'sso_login_failed')
            ->where('entity_id', $provider->id)
            ->latest('created_at')
            ->firstOrFail();

        $metadata = json_encode($event->metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';

        self::assertSame('sso_callback_error', $event->action);
        self::assertSame('failed', $event->status);
        self::assertSame('20000000-0000-0000-0000-000000000001', $event->correlation_id);
        self::assertStringNotContainsString('provider-code', $metadata);
        self::assertStringNotContainsString('access_token', $metadata);
        self::assertStringNotContainsString('refresh_token', $metadata);
        self::assertStringNotContainsString('client_secret', $metadata);
        self::assertStringNotContainsString('authorization_code', $metadata);
    }

    public function test_sso_success_writes_safe_audit_and_security_events_without_provider_token_leakage(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'sso-event-user',
            'email' => 'sso-event-user@example.test',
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
        $linkedIdentity->provider_subject = 'google-subject-sso-event';
        $linkedIdentity->provider_email = 'sso-event-user@example.test';
        $linkedIdentity->provider_username = 'sso-event-user';
        $linkedIdentity->save();

        $state = 'sso-event-state';
        Cache::put(app(SsoProviderService::class)->stateCacheKey($state), [
            'provider_id' => (string) $provider->id,
            'provider_code' => 'google',
            'nonce_hash' => hash('sha256', 'nonce-sso-event'),
            'code_verifier_encrypted' => Crypt::encryptString('verifier-sso-event'),
            'redirect_uri' => 'https://spa.example.test/auth/callback',
            'return_url' => 'https://spa.example.test/return',
            'client_id' => null,
            'platform' => 'web',
            'device_name' => 'MacBook',
            'correlation_id' => '20000000-0000-0000-0000-000000000002',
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
                    'sub' => 'google-subject-sso-event',
                    'email' => 'sso-event-user@example.test',
                    'email_verified' => true,
                    'name' => 'SSO Event User',
                    'preferred_username' => 'sso-event-user',
                    'nonce' => 'nonce-sso-event',
                ]),
            ], 200),
        ]);

        $response = $this->getJson("/api/iam/sso/google/callback?state={$state}&code=provider-code", [
            'X-Request-Id' => '20000000-0000-0000-0000-000000000002',
        ]);

        $response->assertOk();

        $accessToken = (string) $response->json('data.access_token');
        $refreshToken = (string) $response->json('data.refresh_token');

        $audit = IamAuditEvents::query()->where('action', 'auth.sso.login')->latest('created_at')->firstOrFail();
        $security = IamSecurityEvents::query()
            ->where('event_type', 'sso_login_success')
            ->latest('created_at')
            ->firstOrFail();

        $this->assertMetadataSafe($audit->metadata, [$accessToken, $refreshToken, 'provider-access-token', 'google-secret', 'provider-code']);
        $this->assertMetadataSafe($security->metadata, [$accessToken, $refreshToken, 'provider-access-token', 'google-secret', 'provider-code']);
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

    /**
     * @param  array<string, mixed>|null  $metadata
     * @param  array<int, string>  $forbiddenValues
     */
    private function assertMetadataSafe(?array $metadata, array $forbiddenValues): void
    {
        $encoded = json_encode($metadata ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';

        foreach ($forbiddenValues as $forbiddenValue) {
            if ($forbiddenValue === '') {
                continue;
            }

            self::assertStringNotContainsString($forbiddenValue, $encoded);
        }

        foreach (['authorization_code', 'access_token', 'refresh_token', 'client_secret', 'id_token'] as $needle) {
            self::assertStringNotContainsString("\"{$needle}\":", $encoded);
        }
    }

    private function jwt(array $payload): string
    {
        $header = rtrim(strtr(base64_encode(json_encode(['alg' => 'none', 'typ' => 'JWT']) ?: ''), '+/', '-_'), '=');
        $body = rtrim(strtr(base64_encode(json_encode($payload) ?: ''), '+/', '-_'), '=');

        return $header.'.'.$body.'.signature';
    }
}
