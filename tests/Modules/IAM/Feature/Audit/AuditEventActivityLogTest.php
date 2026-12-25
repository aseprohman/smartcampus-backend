<?php

namespace Tests\Modules\IAM\Feature\Audit;

use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class AuditEventActivityLogTest extends IamFeatureTestCase
{
    public function test_audit_event_index_writes_activity_log_and_preserves_response(): void
    {
        $user = $this->createUser([
            'username' => 'audit-activity',
            'email' => 'audit-activity@example.test',
        ]);

        $matching = $this->createAuditEvent([
            'event_type' => 'auth',
            'action' => 'login',
            'status' => 'success',
            'summary' => 'Login processed successfully',
            'actor_id' => $user->id,
        ]);

        $this->actingAs($user, 'api');
        $this->disablePermissionMiddleware();

        $this->getJson('/api/iam/audit-events?filters[event_id]='.urlencode($matching->event_id).'&filters[status]=success&per_page=10&sort_by=occurred_at&sort_direction=desc', [
            'X-Request-Id' => '95000000-0000-4000-8000-000000000001',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.event_id', $matching->event_id)
            ->assertJsonPath('meta.pagination.total', 1);

        $event = $this->latestMongoDocumentByKey('activity_logs', [
            'correlation_id' => '95000000-0000-4000-8000-000000000001',
        ]);

        self::assertNotNull($event);
        self::assertSame('iam.audit_events.index.view', $event['action']);
        self::assertSame((string) $user->id, data_get($event, 'actor.id'));
        self::assertFalse((bool) data_get($event, 'metadata.search_present'));
        self::assertSame(['event_id', 'status'], data_get($event, 'metadata.filter_keys'));
    }
}
