<?php

namespace Tests\Modules\IAM\Feature\Session;

use App\Modules\IAM\Infrastructure\Eloquent\IamSessions;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class SessionRevokeTest extends IamFeatureTestCase
{
    public function test_session_revoke_marks_session_revoked_and_returns_session_resource(): void
    {
        $user = $this->createUser([
            'username' => 'member',
            'email' => 'member@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => 'dddddddd-dddd-4ddd-8ddd-dddddddddddd',
            'name' => 'Portal Client',
        ]);

        $loginResponse = $this->postJson('/api/iam/auth/login', [
            'identifier' => 'member',
            'identifier_type' => 'username',
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
        ]);

        $loginResponse->assertOk();
        $sessionId = (string) $loginResponse->json('data.session.id');

        $this->actingAs($user, 'api');
        $this->disablePermissionMiddleware();

        $response = $this->deleteJson("/api/iam/sessions/{$sessionId}", [], [
            'X-Request-Id' => '33333333-3333-3333-3333-333333333333',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $sessionId)
            ->assertJsonPath('data.is_revoked', true);

        $session = IamSessions::query()->findOrFail($sessionId);
        self::assertSame('revoked', $session->status);
        self::assertNotNull($session->revoked_at);
    }
}
