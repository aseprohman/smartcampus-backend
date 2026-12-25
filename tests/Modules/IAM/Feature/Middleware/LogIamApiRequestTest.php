<?php

namespace Tests\Modules\IAM\Feature\Middleware;

use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class LogIamApiRequestTest extends IamFeatureTestCase
{
    public function test_enabled_api_request_logging_writes_mongo_log_for_protected_iam_route(): void
    {
        config([
            'audit.api_request.enabled' => true,
            'audit.api_request.sample_rate' => 1,
            'audit.api_request.exclude_paths' => [],
        ]);

        $user = $this->createUser([
            'username' => 'api-log-enabled',
            'email' => 'api-log-enabled@example.test',
        ]);

        $this->actingAs($user, 'api')
            ->withHeaders([
                'X-Request-Id' => '97000000-0000-4000-8000-000000000001',
                'Authorization' => 'Bearer sensitive-token-value',
            ])
            ->getJson('/api/iam/auth/me')
            ->assertOk()
            ->assertJsonPath('success', true);

        $document = $this->latestMongoDocumentByKey('api_request_logs', [
            'correlation_id' => '97000000-0000-4000-8000-000000000001',
        ]);

        self::assertNotNull($document);
        self::assertSame('97000000-0000-4000-8000-000000000001', $document['_id']);
        self::assertSame('97000000-0000-4000-8000-000000000001', $document['correlation_id']);
        self::assertSame('iam.auth.me', $document['route_name']);
        self::assertSame('api/iam/auth/me', $document['path']);
        self::assertSame('GET', $document['method']);
        self::assertSame(200, $document['status_code']);
        self::assertSame('success', $document['status']);
        self::assertSame((string) $user->id, (string) $document['actor_id']);
        self::assertSame('user', $document['actor_type']);
        self::assertArrayHasKey('request_size', $document);
        self::assertArrayHasKey('response_size', $document);
        self::assertMatchesRegularExpression('/^[0-9]+(?:\.[0-9])? (?:B|KB|MB)$/', (string) $document['request_size']);
        self::assertMatchesRegularExpression('/^[0-9]+(?:\.[0-9])? (?:B|KB|MB)$/', (string) $document['response_size']);
        self::assertArrayNotHasKey('event_id', $document);
        self::assertArrayNotHasKey('metadata', $document);
        self::assertArrayNotHasKey('request', $document);
        self::assertArrayNotHasKey('response', $document);
        self::assertArrayNotHasKey('source', $document);

        $encoded = json_encode($document, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';

        self::assertFalse(str_contains($encoded, 'sensitive-token-value'));
        self::assertFalse(str_contains(strtolower($encoded), 'authorization'));
    }

    public function test_disabled_api_request_logging_does_not_write_mongo_log(): void
    {
        config([
            'audit.api_request.enabled' => false,
        ]);

        $user = $this->createUser([
            'username' => 'api-log-disabled',
            'email' => 'api-log-disabled@example.test',
        ]);

        $this->actingAs($user, 'api')
            ->getJson('/api/iam/auth/me')
            ->assertOk()
            ->assertJsonPath('success', true);

        self::assertNull($this->latestMongoDocumentByKey('api_request_logs'));
    }
}
