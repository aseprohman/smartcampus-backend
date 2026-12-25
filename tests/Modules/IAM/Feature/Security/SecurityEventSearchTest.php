<?php

namespace Tests\Modules\IAM\Feature\Security;

use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class SecurityEventSearchTest extends IamFeatureTestCase
{
    public function test_security_event_search_filters_and_sorts_results(): void
    {
        $user = $this->createUser([
            'username' => 'auditor',
            'email' => 'auditor@example.test',
        ]);

        $failed = $this->createSecurityEvent([
            'event_type' => 'login',
            'action' => 'failed',
            'status' => 'failed',
            'summary' => 'Invalid credentials',
            'message' => 'Username or password did not match',
            'actor_id' => $user->id,
            'occurred_at' => now()->subMinute(),
        ]);
        $this->createSecurityEvent([
            'event_type' => 'login',
            'action' => 'success',
            'status' => 'success',
            'summary' => 'Login succeeded',
            'message' => 'User reached authenticated state',
            'actor_id' => $user->id,
            'occurred_at' => now()->subMinutes(2),
        ]);

        $this->actingAs($user, 'api');
        $this->disablePermissionMiddleware();

        $response = $this->getJson('/api/iam/security-events?search=login&filters[status]=failed&sort_by=occurred_at&sort_direction=asc&per_page=10', [
            'X-Request-Id' => '55555555-5555-5555-5555-555555555555',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.correlation_id', '55555555-5555-5555-5555-555555555555')
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('data.0.event_id', $failed->event_id)
            ->assertJsonPath('data.0.status', 'failed')
            ->assertJsonPath('data.0.action', 'failed');
    }
}
