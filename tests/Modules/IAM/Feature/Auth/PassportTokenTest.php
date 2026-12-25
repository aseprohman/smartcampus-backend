<?php

namespace Tests\Modules\IAM\Feature\Auth;

use Laravel\Passport\ClientRepository;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class PassportTokenTest extends IamFeatureTestCase
{
    public function test_passport_password_grant_token_endpoint_issues_tokens_for_iam_user(): void
    {
        $user = $this->createUser([
            'username' => 'passport-admin',
            'email' => 'passport-admin@example.test',
        ]);

        $client = app(ClientRepository::class)->createPasswordGrantClient(
            'IAM Test Password Client',
            (string) config('iam.passport.user_provider', config('auth.guards.api.provider', 'users')),
            true
        );

        $response = $this->post('/api/iam/oauth/token', [
            'grant_type' => 'password',
            'client_id' => $client->getKey(),
            'client_secret' => $client->plainSecret,
            'username' => $user->username,
            'password' => 'Secret123!',
            'scope' => '',
        ], [
            'Accept' => 'application/json',
            'X-Request-Id' => '33333333-3333-3333-3333-333333333333',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'token_type',
                'expires_in',
                'access_token',
                'refresh_token',
            ]);
    }
}
