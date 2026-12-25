<?php

namespace Tests\Modules\IAM\Feature\Security;

use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class SecurityEventActivityLogTest extends IamFeatureTestCase
{
    public function test_security_event_index_writes_activity_log_and_preserves_response(): void
    {
        $user = $this->createUser([
            'username' => 'security-activity',
            'email' => 'security-activity@example.test',
        ]);

        $matching = $this->createSecurityEvent([
            'event_type' => 'login',
            'action' => 'failed',
            'status' => 'failed',
            'summary' => 'Invalid credentials',
            'actor_id' => $user->id,
        ]);

        $this->actingAs($user, 'api');
        $this->disablePermissionMiddleware();

        $this->getJson('/api/iam/security-events?filters[event_id]='.urlencode($matching->event_id).'&filters[status]=failed&sort_by=occurred_at&sort_direction=asc&per_page=10', [
            'X-Request-Id' => '96000000-0000-4000-8000-000000000001',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.event_id', $matching->event_id)
            ->assertJsonPath('data.0.status', 'failed');

        $event = $this->latestMongoDocumentByKey('activity_logs', [
            'correlation_id' => '96000000-0000-4000-8000-000000000001',
        ]);

        self::assertNotNull($event);
        self::assertSame('iam.security_events.index.view', $event['action']);
        self::assertSame((string) $user->id, data_get($event, 'actor.id'));
        self::assertFalse((bool) data_get($event, 'metadata.search_present'));
        self::assertSame(['event_id', 'status'], data_get($event, 'metadata.filter_keys'));
    }
}
