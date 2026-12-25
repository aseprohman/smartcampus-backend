<?php

namespace Tests\Modules\IAM\Feature\Auth;

use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class PassportLoginTokenTest extends IamFeatureTestCase
{
    public function test_login_returns_passport_compatible_token_payload_and_bearer_can_access_me(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'passport-login',
            'email' => 'passport-login@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => 'dddddddd-dddd-4ddd-8ddd-dddddddddddd',
            'name' => 'Passport Login Client',
        ]);

        $loginResponse = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'identifier_type' => 'username',
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
        ], [
            'X-Request-Id' => '77777777-7777-7777-7777-777777777777',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('data.status', 'authenticated')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('meta.correlation_id', '77777777-7777-7777-7777-777777777777')
            ->assertJsonMissingPath('data.session.token')
            ->assertJsonMissingPath('data.tokens.family_id');

        self::assertIsString($loginResponse->json('data.access_token'));
        self::assertIsString($loginResponse->json('data.refresh_token'));
        self::assertIsInt($loginResponse->json('data.expires_in'));

        app('auth')->forgetGuards();

        $meResponse = $this->withHeader('Authorization', 'Bearer '.$loginResponse->json('data.access_token'))
            ->getJson('/api/iam/auth/me');

        $meResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.username', $user->username);
    }
}
