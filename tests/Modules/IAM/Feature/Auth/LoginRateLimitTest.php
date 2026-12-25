<?php

namespace Tests\Modules\IAM\Feature\Auth;

use App\Modules\IAM\Application\Services\IamLoginRateLimiter;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class LoginRateLimitTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'iam.login.max_attempts' => 2,
            'iam.login.decay_seconds' => 900,
        ]);
    }

    public function test_failed_login_increments_hashed_rate_limit_key(): void
    {
        $this->provisionPassportPasswordGrantClient();
        $user = $this->createUser([
            'username' => 'member-rate-limit',
            'email' => 'member-rate-limit@example.test',
        ]);
        app(IamLoginRateLimiter::class)->clear((string) $user->username, '127.0.0.1');
        $client = $this->createClient([
            'client_id' => '11111111-1111-4111-8111-111111111111',
            'name' => 'Login Rate Limit Client',
        ]);

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'identifier_type' => 'username',
            'password' => 'WrongSecret123!',
            'client_id' => $client->client_id,
        ], [
            'X-Request-Id' => '11111111-1111-1111-1111-111111111111',
        ]);

        $response->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Invalid credentials.');

        $rateLimiter = app(IamLoginRateLimiter::class);
        $key = $rateLimiter->key((string) $user->username, '127.0.0.1');

        self::assertStringContainsString('-iam-rate-login-', $key);
        self::assertStringNotContainsString((string) $user->username, $key);
        self::assertStringNotContainsString('127.0.0.1', $key);
        self::assertSame(1, $rateLimiter->attempts((string) $user->username, '127.0.0.1'));
    }

    public function test_rate_limited_login_returns_standard_api_error_response(): void
    {
        $this->provisionPassportPasswordGrantClient();
        $user = $this->createUser([
            'username' => 'member-rate-limited',
            'email' => 'member-rate-limited@example.test',
        ]);
        app(IamLoginRateLimiter::class)->clear((string) $user->username, '127.0.0.1');
        $client = $this->createClient([
            'client_id' => '22222222-2222-4222-8222-222222222222',
            'name' => 'Login Rate Limited Client',
        ]);

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->postJson('/api/iam/auth/login', [
                'identifier' => $user->username,
                'identifier_type' => 'username',
                'password' => 'WrongSecret123!',
                'client_id' => $client->client_id,
            ]);
        }

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'identifier_type' => 'username',
            'password' => 'WrongSecret123!',
            'client_id' => $client->client_id,
        ], [
            'X-Request-Id' => '22222222-2222-2222-2222-222222222222',
        ]);

        $response->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Too many login attempts. Please try again later.');

        self::assertNotNull($response->json('errors.locked_until'));
    }

    public function test_successful_login_clears_rate_limiter_counter(): void
    {
        $this->provisionPassportPasswordGrantClient();
        $user = $this->createUser([
            'username' => 'member-rate-clear',
            'email' => 'member-rate-clear@example.test',
        ]);
        app(IamLoginRateLimiter::class)->clear((string) $user->username, '127.0.0.1');
        $client = $this->createClient([
            'client_id' => '33333333-3333-4333-8333-333333333333',
            'name' => 'Login Rate Clear Client',
        ]);

        $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'identifier_type' => 'username',
            'password' => 'WrongSecret123!',
            'client_id' => $client->client_id,
        ]);

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => strtoupper((string) $user->username),
            'identifier_type' => 'username',
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
        ], [
            'X-Request-Id' => '33333333-3333-3333-3333-333333333333',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Login processed successfully.');

        $rateLimiter = app(IamLoginRateLimiter::class);

        self::assertSame(0, $rateLimiter->attempts((string) $user->username, '127.0.0.1'));
    }
}
