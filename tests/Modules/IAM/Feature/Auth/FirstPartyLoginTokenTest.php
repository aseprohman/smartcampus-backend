<?php

namespace Tests\Modules\IAM\Feature\Auth;

use App\Modules\IAM\Infrastructure\Eloquent\IamLoginAttempts;
use App\Modules\IAM\Infrastructure\Eloquent\IamSecurityEvents;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class FirstPartyLoginTokenTest extends IamFeatureTestCase
{
    public function test_first_party_login_without_client_id_still_returns_passport_tokens(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'first-party-user',
            'email' => 'first-party-user@example.test',
        ]);

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'password' => 'Secret123!',
            'device_name' => ' Mobile App ',
        ], [
            'X-Request-Id' => '81818181-8181-8181-8181-818181818181',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'authenticated')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.session.device_name', 'Mobile App')
            ->assertJsonPath('meta.correlation_id', '81818181-8181-8181-8181-818181818181')
            ->assertJsonMissingPath('data.client_secret')
            ->assertJsonMissingPath('data.client_secret_hash')
            ->assertJsonMissingPath('data.client_secret_encrypted');

        self::assertIsString($response->json('data.access_token'));
        self::assertNotSame('', (string) $response->json('data.access_token'));
        self::assertIsString($response->json('data.refresh_token'));
        self::assertNotSame('', (string) $response->json('data.refresh_token'));
        self::assertIsInt($response->json('data.expires_in'));
        self::assertSame(1, Token::query()->where('user_id', $user->id)->count());
        self::assertSame(1, RefreshToken::query()->count());
        self::assertSame('succeeded', IamLoginAttempts::query()->latest('created_at')->firstOrFail()->status);
    }

    public function test_first_party_login_rejects_client_secret_payload_without_leaking_it(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $this->createUser([
            'username' => 'first-party-secret-check',
            'email' => 'first-party-secret-check@example.test',
        ]);

        $loginAttemptCountBefore = IamLoginAttempts::query()->count();
        $securityEventCountBefore = IamSecurityEvents::query()->count();

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => 'first-party-secret-check',
            'password' => 'Secret123!',
            'client_secret' => 'frontend-must-not-know-this',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.client_secret.0', 'The client secret field is prohibited.')
            ->assertJsonMissingPath('data.client_secret')
            ->assertJsonMissingPath('trace')
            ->assertJsonMissingPath('exception');

        $response->assertDontSee('frontend-must-not-know-this');

        self::assertSame($loginAttemptCountBefore, IamLoginAttempts::query()->count());
        self::assertSame($securityEventCountBefore, IamSecurityEvents::query()->count());
        self::assertSame(0, Token::query()->count());
        self::assertSame(0, RefreshToken::query()->count());
    }
}
