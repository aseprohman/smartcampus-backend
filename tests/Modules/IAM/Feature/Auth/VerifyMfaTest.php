<?php

namespace Tests\Modules\IAM\Feature\Auth;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Infrastructure\Eloquent\IamMfaChallenges;
use App\Modules\IAM\Infrastructure\Eloquent\IamMfaMethods;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class VerifyMfaTest extends IamFeatureTestCase
{
    public function test_verify_mfa_issues_passport_tokens_and_consumes_challenge(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'mfa-verify',
            'email' => 'mfa-verify@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => '12121212-1212-4fff-8fff-121212121212',
            'name' => 'MFA Verify Client',
        ]);
        $method = $this->createMfaMethod($user->id);
        $challengeToken = 'verify-mfa-token';
        $challenge = $this->createPendingChallenge($user->id, $method->id, $client, $challengeToken, '123456');

        $response = $this->postJson('/api/iam/auth/verify-mfa', [
            'challenge_token' => $challengeToken,
            'code' => '123456',
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
            'guard' => 'api',
            'device_name' => 'MFA Device',
        ], [
            'X-Request-Id' => '91919191-9191-9191-9191-919191919191',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'authenticated')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.challenge.id', $challenge->id)
            ->assertJsonPath('meta.correlation_id', '91919191-9191-9191-9191-919191919191');

        self::assertIsString($response->json('data.access_token'));
        self::assertIsString($response->json('data.refresh_token'));
        self::assertIsInt($response->json('data.expires_in'));

        $challenge->refresh();
        self::assertSame('consumed', $challenge->status);
        self::assertNotNull($challenge->used_at);
        self::assertNotNull($challenge->consumed_at);
        self::assertTrue(Token::query()->where('user_id', $user->id)->exists());
        self::assertTrue(RefreshToken::query()->exists());
    }

    public function test_verify_mfa_with_invalid_code_increments_attempt_and_returns_unauthenticated(): void
    {
        $user = $this->createUser([
            'username' => 'mfa-invalid',
            'email' => 'mfa-invalid@example.test',
        ]);
        $method = $this->createMfaMethod($user->id);
        $challengeToken = 'invalid-mfa-token';
        $challenge = $this->createPendingChallenge($user->id, $method->id, null, $challengeToken, '123456');

        $response = $this->postJson('/api/iam/auth/verify-mfa', [
            'challenge_token' => $challengeToken,
            'code' => '000000',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'MFA code is invalid.')
            ->assertJsonPath('code', ErrorCode::UNAUTHENTICATED->value);

        $challenge->refresh();
        self::assertSame(1, $challenge->attempt_count);
        self::assertSame('pending', $challenge->status);

        $mongoLoginAttempt = $this->latestMongoDocumentByKey('login_attempts');

        self::assertIsArray($mongoLoginAttempt);
        self::assertSame('mfa', $mongoLoginAttempt['name']);
        self::assertSame('failed', $mongoLoginAttempt['status']);
        self::assertSame('invalid_code', $mongoLoginAttempt['reason']);
        self::assertSame('mfa', $mongoLoginAttempt['identifier_type']);
        self::assertSame((string) $user->id, (string) $mongoLoginAttempt['user_id']);
        self::assertSame('api', $mongoLoginAttempt['guard']);
        self::assertFalse($mongoLoginAttempt['remember_me']);
        self::assertArrayNotHasKey('metadata', $mongoLoginAttempt);
    }

    public function test_verify_mfa_requires_password_before_passport_token_issuance(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'mfa-password-required',
            'email' => 'mfa-password-required@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => '13131313-1313-4fff-8fff-131313131313',
            'name' => 'MFA Password Required Client',
        ]);
        $method = $this->createMfaMethod($user->id);
        $challenge = $this->createPendingChallenge($user->id, $method->id, $client, 'mfa-password-token', '123456');

        $response = $this->postJson('/api/iam/auth/verify-mfa', [
            'challenge_token' => 'mfa-password-token',
            'code' => '123456',
            'client_id' => $client->client_id,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Password is required to complete MFA verification.')
            ->assertJsonPath('errors.password.0', 'The password field is required.')
            ->assertJsonPath('code', ErrorCode::VALIDATION_ERROR->value);

        $challenge->refresh();
        self::assertSame('pending', $challenge->status);
        self::assertSame(0, Token::query()->where('user_id', $user->id)->count());
    }

    public function test_verify_mfa_rejects_client_mismatch(): void
    {
        $user = $this->createUser([
            'username' => 'mfa-client-mismatch',
            'email' => 'mfa-client-mismatch@example.test',
        ]);
        $expectedClient = $this->createClient([
            'client_id' => '14141414-1414-4fff-8fff-141414141414',
            'name' => 'Expected Client',
        ]);
        $otherClient = $this->createClient([
            'client_id' => '15151515-1515-4fff-8fff-151515151515',
            'name' => 'Other Client',
        ]);
        $method = $this->createMfaMethod($user->id);
        $challenge = $this->createPendingChallenge($user->id, $method->id, $expectedClient, 'mfa-mismatch-token', '123456');

        $response = $this->postJson('/api/iam/auth/verify-mfa', [
            'challenge_token' => 'mfa-mismatch-token',
            'code' => '123456',
            'password' => 'Secret123!',
            'client_id' => $otherClient->client_id,
        ]);

        $response->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'MFA challenge client mismatch.')
            ->assertJsonPath('code', ErrorCode::CONFLICT->value);

        $challenge->refresh();
        self::assertSame('pending', $challenge->status);
    }

    private function createMfaMethod(string $userId): IamMfaMethods
    {
        $method = new IamMfaMethods;
        $method->id = (string) Str::uuid();
        $method->user_id = $userId;
        $method->method_type = 'totp';
        $method->label = 'Primary TOTP';
        $method->channel = 'app';
        $method->identifier = 'mfa@example.test';
        $method->status = 'active';
        $method->is_primary = true;
        $method->verified_at = now();
        $method->metadata = [];
        $method->save();

        return $method;
    }

    private function createPendingChallenge(
        string $userId,
        string $methodId,
        ?OAuthClient $client,
        string $plainChallengeToken,
        string $code,
    ): IamMfaChallenges {
        $challenge = new IamMfaChallenges;
        $challenge->id = (string) Str::uuid();
        $challenge->user_id = $userId;
        $challenge->mfa_method_id = $methodId;
        $challenge->client_id = $client?->id;
        $challenge->token_hash = hash('sha256', $plainChallengeToken);
        $challenge->challenge_type = 'totp';
        $challenge->status = 'pending';
        $challenge->attempt_count = 0;
        $challenge->max_attempts = 5;
        $challenge->issued_at = now();
        $challenge->expires_at = now()->addMinutes(10);
        $challenge->correlation_id = (string) Str::uuid();
        $challenge->metadata = [
            'code_hash' => Hash::make($code),
            'guard' => 'api',
            'remember_me' => false,
            'client_id' => $client?->id,
            'device_name' => 'MFA Device',
            'login_identifier' => 'mfa-verify',
            'login_identifier_type' => 'username',
        ];
        $challenge->save();

        return $challenge;
    }
}
