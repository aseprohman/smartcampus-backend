<?php

namespace Tests\Modules\IAM\Feature\Auth;

use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class PassportRevokeTokenEndpointTest extends IamFeatureTestCase
{
    public function test_revoke_endpoint_revokes_bearer_token_and_blocks_future_me_requests(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'passport-revoke',
            'email' => 'passport-revoke@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => 'abababab-abab-4bab-8bab-abababababab',
            'name' => 'Passport Revoke Client',
        ]);

        $loginResponse = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'identifier_type' => 'username',
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
        ]);

        $loginResponse->assertOk();
        $this->disablePermissionMiddleware();

        $accessToken = (string) $loginResponse->json('data.access_token');

        $revokeResponse = $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->postJson('/api/iam/oauth/tokens/revoke', [
                'token' => $accessToken,
            ]);

        $revokeResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Token revoked successfully.')
            ->assertJsonPath('data.type', 'access')
            ->assertJsonPath('data.revoked', true)
            ->assertJsonMissingPath('data.access_token.id')
            ->assertJsonMissingPath('data.refresh_token.id');

        app('auth')->forgetGuards();

        $meResponse = $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->getJson('/api/iam/auth/me');

        $meResponse->assertStatus(401);
    }
}
