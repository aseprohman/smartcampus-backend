<?php

namespace Tests\Modules\IAM\Feature\Auth;

use App\Modules\IAM\Infrastructure\Eloquent\IamAuditEvents;
use App\Modules\IAM\Infrastructure\Eloquent\IamSecurityEvents;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class AuthEventLoggingTest extends IamFeatureTestCase
{
    public function test_login_failure_writes_safe_security_event_without_sensitive_metadata(): void
    {
        $user = $this->createUser([
            'username' => 'event-failure',
            'email' => 'event-failure@example.test',
        ]);

        $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'password' => 'WrongPassword!',
            'client_secret' => null,
        ], [
            'X-Request-Id' => '10000000-0000-0000-0000-000000000001',
        ])->assertStatus(401);

        $event = IamSecurityEvents::query()->latest('created_at')->firstOrFail();
        $metadata = json_encode($event->metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';

        self::assertSame('login', $event->event_type);
        self::assertSame('failed', $event->action);
        self::assertSame('failed', $event->status);
        self::assertSame('10000000-0000-0000-0000-000000000001', $event->correlation_id);
        self::assertStringNotContainsString('WrongPassword!', $metadata);
        self::assertStringNotContainsString('access_token', $metadata);
        self::assertStringNotContainsString('refresh_token', $metadata);
        self::assertStringNotContainsString('client_secret', $metadata);
        self::assertStringNotContainsString($user->username, $metadata);
    }

    public function test_login_success_refresh_and_logout_write_safe_events_without_token_leakage(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'event-success',
            'email' => 'event-success@example.test',
        ]);

        $loginResponse = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'password' => 'Secret123!',
            'device_name' => 'Auth Event Device',
        ], [
            'X-Request-Id' => '10000000-0000-0000-0000-000000000002',
        ]);

        $loginResponse->assertOk();

        $accessToken = (string) $loginResponse->json('data.access_token');
        $refreshToken = (string) $loginResponse->json('data.refresh_token');
        $sessionId = (string) $loginResponse->json('data.session.id');

        $loginAudit = IamAuditEvents::query()->where('action', 'auth.login')->latest('created_at')->firstOrFail();
        $loginSecurity = IamSecurityEvents::query()
            ->where('event_type', 'login')
            ->where('action', 'success')
            ->latest('created_at')
            ->firstOrFail();

        $this->assertMetadataDoesNotLeakToken($loginAudit->metadata, [$accessToken, $refreshToken]);
        $this->assertMetadataDoesNotLeakToken($loginSecurity->metadata, [$accessToken, $refreshToken]);

        $refreshResponse = $this->postJson('/api/iam/auth/refresh', [
            'refresh_token' => $refreshToken,
        ], [
            'X-Request-Id' => '10000000-0000-0000-0000-000000000003',
        ]);

        $refreshResponse->assertOk();

        $refreshedAccessToken = (string) $refreshResponse->json('data.access_token');
        $refreshedRefreshToken = (string) $refreshResponse->json('data.refresh_token');

        $refreshSecurity = IamSecurityEvents::query()
            ->where('event_type', 'token_refreshed')
            ->where('action', 'refresh')
            ->latest('created_at')
            ->firstOrFail();

        $this->assertMetadataDoesNotLeakToken($refreshSecurity->metadata, [
            $refreshToken,
            $refreshedAccessToken,
            $refreshedRefreshToken,
        ]);

        $this->disablePermissionMiddleware();

        $this->withHeader('Authorization', 'Bearer '.$refreshedAccessToken)
            ->postJson('/api/iam/auth/logout', [
                'session_id' => $sessionId,
            ], [
                'X-Request-Id' => '10000000-0000-0000-0000-000000000004',
            ])->assertOk();

        $logoutAudit = IamAuditEvents::query()->where('action', 'auth.logout')->latest('created_at')->firstOrFail();
        $logoutSecurity = IamSecurityEvents::query()
            ->where('event_type', 'session')
            ->where('action', 'logout')
            ->latest('created_at')
            ->firstOrFail();

        $this->assertMetadataDoesNotLeakToken($logoutAudit->metadata, [$accessToken, $refreshToken, $refreshedAccessToken, $refreshedRefreshToken]);
        $this->assertMetadataDoesNotLeakToken($logoutSecurity->metadata, [$accessToken, $refreshToken, $refreshedAccessToken, $refreshedRefreshToken]);
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     * @param  array<int, string>  $rawValues
     */
    private function assertMetadataDoesNotLeakToken(?array $metadata, array $rawValues): void
    {
        $encoded = json_encode($metadata ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';

        foreach ($rawValues as $rawValue) {
            if ($rawValue === '') {
                continue;
            }

            self::assertStringNotContainsString($rawValue, $encoded);
        }

        foreach (['password', 'access_token', 'refresh_token', 'client_secret', 'authorization_code'] as $needle) {
            if (Str::contains($encoded, "\"{$needle}\":")) {
                self::fail("Sensitive metadata key {$needle} should not be present.");
            }
        }
    }
}
