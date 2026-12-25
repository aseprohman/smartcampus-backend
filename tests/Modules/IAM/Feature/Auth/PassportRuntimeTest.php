<?php

namespace Tests\Modules\IAM\Feature\Auth;

use App\Modules\IAM\Infrastructure\Eloquent\IamOauthAccessTokens;
use App\Modules\IAM\Infrastructure\Eloquent\IamOauthAuthCodes;
use App\Modules\IAM\Infrastructure\Eloquent\IamOauthRefreshTokens;
use App\Modules\IAM\Infrastructure\Eloquent\IamOauthTokenFamilies;
use Laravel\Passport\RefreshToken as PassportRefreshToken;
use Laravel\Passport\Token as PassportToken;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class PassportRuntimeTest extends IamFeatureTestCase
{
    public function test_login_writes_passport_runtime_tokens_without_writing_legacy_iam_oauth_runtime_tables(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'passport-runtime-login',
            'email' => 'passport-runtime-login@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => 'passport-runtime-login-client',
            'name' => 'Passport Runtime Login Client',
        ]);

        $legacyCountsBefore = $this->legacyRuntimeCounts();
        $passportAccessTokenCountBefore = PassportToken::query()->count();
        $passportRefreshTokenCountBefore = PassportRefreshToken::query()->count();

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'authenticated')
            ->assertJsonPath('data.token_type', 'Bearer');

        self::assertSame($passportAccessTokenCountBefore + 1, PassportToken::query()->count());
        self::assertSame($passportRefreshTokenCountBefore + 1, PassportRefreshToken::query()->count());
        self::assertSame($legacyCountsBefore, $this->legacyRuntimeCounts());
    }

    public function test_refresh_uses_passport_runtime_tables_without_writing_legacy_iam_oauth_runtime_tables(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'passport-runtime-refresh',
            'email' => 'passport-runtime-refresh@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => 'passport-runtime-refresh-client',
            'name' => 'Passport Runtime Refresh Client',
        ]);

        $loginResponse = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->email,
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
        ]);

        $loginResponse->assertOk();

        $legacyCountsBefore = $this->legacyRuntimeCounts();
        $passportAccessTokenCountBefore = PassportToken::query()->count();
        $passportRefreshTokenCountBefore = PassportRefreshToken::query()->count();

        $response = $this->postJson('/api/iam/auth/refresh', [
            'refresh_token' => (string) $loginResponse->json('data.refresh_token'),
            'client_id' => $client->client_id,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer');

        self::assertSame($passportAccessTokenCountBefore + 1, PassportToken::query()->count());
        self::assertSame($passportRefreshTokenCountBefore + 1, PassportRefreshToken::query()->count());
        self::assertSame($legacyCountsBefore, $this->legacyRuntimeCounts());
    }

    public function test_revoke_marks_passport_tokens_revoked_without_writing_legacy_iam_oauth_runtime_tables(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'passport-runtime-revoke',
            'email' => 'passport-runtime-revoke@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => 'passport-runtime-revoke-client',
            'name' => 'Passport Runtime Revoke Client',
        ]);

        $loginResponse = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
        ]);

        $loginResponse->assertOk();
        $this->disablePermissionMiddleware();

        $accessToken = (string) $loginResponse->json('data.access_token');
        $legacyCountsBefore = $this->legacyRuntimeCounts();

        $revokeResponse = $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->postJson('/api/iam/oauth/tokens/revoke', [
                'token' => $accessToken,
            ]);

        $revokeResponse->assertOk()
            ->assertJsonPath('data.type', 'access')
            ->assertJsonPath('data.revoked', true);

        $passportToken = PassportToken::query()->where('user_id', $user->id)->firstOrFail();
        $passportRefreshToken = PassportRefreshToken::query()->where('access_token_id', $passportToken->getKey())->firstOrFail();

        self::assertTrue((bool) $passportToken->revoked);
        self::assertTrue((bool) $passportRefreshToken->revoked);
        self::assertSame($legacyCountsBefore, $this->legacyRuntimeCounts());
    }

    /**
     * @return array{access_tokens:int,refresh_tokens:int,auth_codes:int,token_families:int}
     */
    private function legacyRuntimeCounts(): array
    {
        return [
            'access_tokens' => IamOauthAccessTokens::query()->count(),
            'refresh_tokens' => IamOauthRefreshTokens::query()->count(),
            'auth_codes' => IamOauthAuthCodes::query()->count(),
            'token_families' => IamOauthTokenFamilies::query()->count(),
        ];
    }
}
