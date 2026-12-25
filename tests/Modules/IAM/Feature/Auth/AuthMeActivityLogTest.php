<?php

namespace Tests\Modules\IAM\Feature\Auth;

use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class AuthMeActivityLogTest extends IamFeatureTestCase
{
    public function test_me_writes_activity_log_without_changing_response_shape(): void
    {
        $user = $this->createUser([
            'username' => 'activity-me',
            'email' => 'activity-me@example.test',
        ]);

        $this->actingAs($user, 'api')
            ->getJson('/api/iam/auth/me', [
                'X-Request-Id' => '94000000-0000-4000-8000-000000000001',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.username', $user->username);

        $event = $this->latestMongoDocumentByKey('activity_logs', [
            'correlation_id' => '94000000-0000-4000-8000-000000000001',
        ]);

        self::assertNotNull($event);
        self::assertSame('iam.auth.me.view', $event['action']);
        self::assertSame((string) $user->id, data_get($event, 'actor.id'));
        self::assertSame((string) $user->id, data_get($event, 'entity.id'));
    }
}
