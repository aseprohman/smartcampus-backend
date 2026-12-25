<?php

namespace Tests\Modules\IAM\Feature\Audit;

use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class AuditEventSearchTest extends IamFeatureTestCase
{
    public function test_audit_event_search_returns_matching_rows_and_pagination_metadata(): void
    {
        $user = $this->createUser([
            'username' => 'auditor',
            'email' => 'auditor@example.test',
        ]);

        $matching = $this->createAuditEvent([
            'event_type' => 'auth',
            'action' => 'login',
            'status' => 'success',
            'summary' => 'Login processed successfully',
            'message' => 'User authenticated through portal',
            'actor_id' => $user->id,
            'occurred_at' => now()->subMinute(),
        ]);
        $this->createAuditEvent([
            'event_type' => 'auth',
            'action' => 'logout',
            'status' => 'success',
            'summary' => 'Logout processed successfully',
            'message' => 'Session revoked by user',
            'actor_id' => $user->id,
            'occurred_at' => now()->subMinutes(2),
        ]);

        $this->actingAs($user, 'api');
        $this->disablePermissionMiddleware();

        $response = $this->getJson('/api/iam/audit-events?search=login&filters[status]=success&per_page=1&sort_by=occurred_at&sort_direction=desc', [
            'X-Request-Id' => '44444444-4444-4444-4444-444444444444',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.correlation_id', '44444444-4444-4444-4444-444444444444')
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('data.0.event_id', $matching->event_id)
            ->assertJsonPath('data.0.summary', 'Login processed successfully');
    }
}
