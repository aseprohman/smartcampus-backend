<?php

namespace Tests\Modules\IAM\Feature\IdentityProvider;

use Illuminate\Support\Facades\Http;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class IdentityProviderIntegrationEventTest extends IamFeatureTestCase
{
    public function test_identity_provider_test_writes_successful_integration_events_without_secret_leakage(): void
    {
        Http::fake([
            'https://issuer.example.test/.well-known/openid-configuration' => Http::response([
                'issuer' => 'https://issuer.example.test',
                'authorization_endpoint' => 'https://issuer.example.test/auth',
                'token_endpoint' => 'https://issuer.example.test/token',
                'userinfo_endpoint' => 'https://issuer.example.test/userinfo',
                'jwks_uri' => 'https://issuer.example.test/jwks',
            ], 200),
            'https://issuer.example.test/jwks' => Http::response(['keys' => []], 200),
        ]);

        $user = $this->createUser([
            'username' => 'idp-integration-success',
            'email' => 'idp-integration-success@example.test',
        ]);

        $this->actingAs($user, 'api');
        $this->disablePermissionMiddleware();

        $this->postJson('/api/iam/identity-providers/test', [
            'code' => 'google-sso',
            'type' => 'oidc',
            'issuer_url' => 'https://issuer.example.test',
            'client_secret' => 'top-secret-value',
        ], [
            'X-Request-Id' => '99000000-0000-4000-8000-000000000001',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.ok', true)
            ->assertJsonPath('data.provider.code', 'google-sso');

        $events = $this->mongoCollectionByKey('integration_events')
            ->find(['correlation_id' => '99000000-0000-4000-8000-000000000001'])
            ->toArray();
        $payloads = array_values(array_filter(array_map(
            fn (mixed $document): ?array => $this->mongoDocumentToArray($document),
            $events
        )));

        self::assertNotEmpty($payloads);
        self::assertTrue(collect($payloads)->contains(fn (array $payload): bool => in_array($payload['action'], [
            'iam.identity_provider.discovery.fetch',
            'iam.identity_provider.test_connection.success',
        ], true)));

        $encoded = json_encode($payloads, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';
        self::assertFalse(str_contains($encoded, 'top-secret-value'));
    }

    public function test_identity_provider_test_writes_failed_integration_event_offline(): void
    {
        Http::fake([
            'https://issuer-failed.example.test/.well-known/openid-configuration' => Http::response([], 500),
        ]);

        $user = $this->createUser([
            'username' => 'idp-integration-failed',
            'email' => 'idp-integration-failed@example.test',
        ]);

        $this->actingAs($user, 'api');
        $this->disablePermissionMiddleware();

        $this->postJson('/api/iam/identity-providers/test', [
            'code' => 'microsoft-sso',
            'type' => 'oidc',
            'issuer_url' => 'https://issuer-failed.example.test',
        ], [
            'X-Request-Id' => '99000000-0000-4000-8000-000000000002',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.ok', false)
            ->assertJsonPath('data.provider.code', 'microsoft-sso');

        $event = $this->latestMongoDocumentByKey('integration_events', [
            'correlation_id' => '99000000-0000-4000-8000-000000000002',
            'action' => 'iam.identity_provider.test_connection.failed',
        ]);

        self::assertNotNull($event);
        self::assertSame('failed', $event['status']);
        self::assertSame('99000000-0000-4000-8000-000000000002', $event['correlation_id']);
    }
}
