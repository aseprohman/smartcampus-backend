<?php

namespace Tests\Modules\IAM\Feature\Middleware;

use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class ActiveAccountSecurityEventTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['audit.defer_until_commit' => false]);
    }

    public function test_locked_account_access_is_blocked_and_logged(): void
    {
        $user = $this->createUser([
            'username' => 'locked-account',
            'email' => 'locked-account@example.test',
            'locked_at' => now(),
        ]);

        $response = $this->actingAs($user, 'api')->getJson('/api/iam/auth/me', [
            'X-Request-Id' => '92000000-0000-4000-8000-000000000001',
        ]);

        $response->assertStatus(423)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'User account is locked.');

        $event = $this->latestMongoDocumentByKey('security_events', [
            'correlation_id' => '92000000-0000-4000-8000-000000000001',
        ]);

        self::assertNotNull($event);
        self::assertSame('account', $event['event_type']);
        self::assertSame('iam.account.locked_access_blocked', $event['action']);
        self::assertSame('blocked', $event['status']);
        self::assertSame((string) $user->id, data_get($event, 'actor.id'));
        self::assertSame('92000000-0000-4000-8000-000000000001', $event['correlation_id']);
    }

    public function test_inactive_account_access_is_blocked_and_logged(): void
    {
        $user = $this->createUser([
            'username' => 'inactive-account',
            'email' => 'inactive-account@example.test',
            'status' => 'inactive',
        ]);

        $response = $this->actingAs($user, 'api')->getJson('/api/iam/auth/me', [
            'X-Request-Id' => '92000000-0000-4000-8000-000000000002',
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'User account is not active.');

        $event = $this->latestMongoDocumentByKey('security_events', [
            'correlation_id' => '92000000-0000-4000-8000-000000000002',
        ]);

        self::assertNotNull($event);
        self::assertSame('account', $event['event_type']);
        self::assertSame('iam.account.inactive_access_blocked', $event['action']);
        self::assertSame('blocked', $event['status']);
        self::assertSame((string) $user->id, data_get($event, 'actor.id'));
        self::assertSame('92000000-0000-4000-8000-000000000002', $event['correlation_id']);
    }
}
