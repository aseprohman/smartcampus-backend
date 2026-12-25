<?php

namespace Tests\Modules\IAM\Feature\Auth;

use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class RefreshTokenTest extends IamFeatureTestCase
{
    public function test_refresh_token_rotates_passport_tokens_and_revokes_previous_pair(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'member',
            'email' => 'member@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb',
            'name' => 'Portal Client',
        ]);

        $loginResponse = $this->postJson('/api/iam/auth/login', [
            'identifier' => 'member',
            'identifier_type' => 'username',
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
        ]);

        $loginResponse->assertOk();

        $originalAccessToken = Token::query()->where('user_id', $user->id)->firstOrFail();
        $originalRefreshToken = RefreshToken::query()->where('access_token_id', $originalAccessToken->id)->firstOrFail();
        $refreshToken = (string) $loginResponse->json('data.refresh_token');

        $response = $this->postJson('/api/iam/auth/refresh', [
            'refresh_token' => $refreshToken,
            'client_id' => $client->client_id,
        ], [
            'X-Request-Id' => '55555555-5555-5555-5555-555555555555',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.access_token', fn (mixed $value): bool => is_string($value) && $value !== '')
            ->assertJsonPath('data.refresh_token', fn (mixed $value): bool => is_string($value) && $value !== '' && $value !== $refreshToken)
            ->assertJsonPath('data.expires_in', fn (mixed $value): bool => is_int($value) && $value > 0);

        self::assertTrue((bool) Token::query()->findOrFail($originalAccessToken->id)->revoked);
        self::assertTrue((bool) RefreshToken::query()->findOrFail($originalRefreshToken->id)->revoked);
        self::assertSame(2, Token::query()->where('user_id', $user->id)->count());
        self::assertGreaterThanOrEqual(2, RefreshToken::query()->count());
        self::assertTrue(
            RefreshToken::query()
                ->where('access_token_id', '!=', $originalAccessToken->id)
                ->where('revoked', false)
                ->exists()
        );
    }
}
