<?php

namespace Tests\Modules\IAM\Feature\Auth;

use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class PassportRefreshTokenTest extends IamFeatureTestCase
{
    public function test_auth_refresh_alias_returns_passport_compatible_payload(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'passport-refresh',
            'email' => 'passport-refresh@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => 'eeeeeeee-eeee-4eee-8eee-eeeeeeeeeeee',
            'name' => 'Passport Refresh Client',
        ]);

        $loginResponse = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'identifier_type' => 'username',
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
        ]);

        $loginResponse->assertOk();

        $refreshResponse = $this->postJson('/api/iam/auth/refresh', [
            'refresh_token' => $loginResponse->json('data.refresh_token'),
            'client_id' => $client->client_id,
        ], [
            'X-Request-Id' => '88888888-8888-8888-8888-888888888888',
        ]);

        $refreshResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('meta.correlation_id', '88888888-8888-8888-8888-888888888888')
            ->assertJsonMissingPath('data.family_id')
            ->assertJsonMissingPath('data.access_token_id')
            ->assertJsonMissingPath('data.refresh_token_id');

        self::assertIsString($refreshResponse->json('data.access_token'));
        self::assertIsString($refreshResponse->json('data.refresh_token'));
        self::assertIsInt($refreshResponse->json('data.expires_in'));
    }

    public function test_legacy_oauth_refresh_alias_remains_compatible_while_auth_refresh_is_canonical(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'passport-refresh-legacy',
            'email' => 'passport-refresh-legacy@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => 'f0f0f0f0-eeee-4eee-8eee-f0f0f0f0f0f0',
            'name' => 'Passport Refresh Legacy Client',
        ]);

        $loginResponse = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'identifier_type' => 'username',
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
        ]);

        $loginResponse->assertOk();

        $refreshResponse = $this->postJson('/api/iam/oauth/tokens/refresh', [
            'refresh_token' => $loginResponse->json('data.refresh_token'),
            'client_id' => $client->client_id,
        ]);

        $refreshResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer');

        self::assertIsString($refreshResponse->json('data.access_token'));
        self::assertIsString($refreshResponse->json('data.refresh_token'));
        self::assertIsInt($refreshResponse->json('data.expires_in'));
    }
}
