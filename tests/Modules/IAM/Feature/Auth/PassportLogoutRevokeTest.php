<?php

namespace Tests\Modules\IAM\Feature\Auth;

use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class PassportLogoutRevokeTest extends IamFeatureTestCase
{
    public function test_logout_revokes_bearer_token_and_blocks_future_me_requests(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'passport-logout',
            'email' => 'passport-logout@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => 'ffffffff-ffff-4fff-8fff-ffffffffffff',
            'name' => 'Passport Logout Client',
        ]);

        $loginResponse = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'identifier_type' => 'username',
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
            'device_name' => 'Regression Device',
        ]);

        $loginResponse->assertOk();
        $this->disablePermissionMiddleware();

        $accessToken = (string) $loginResponse->json('data.access_token');
        $sessionId = (string) $loginResponse->json('data.session.id');

        $logoutResponse = $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->postJson('/api/iam/auth/logout', [
                'session_id' => $sessionId,
            ]);

        $logoutResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tokens.0.type', 'access')
            ->assertJsonPath('data.tokens.0.revoked', true);

        app('auth')->forgetGuards();

        $meResponse = $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->getJson('/api/iam/auth/me');

        $meResponse->assertStatus(401);
    }
}
