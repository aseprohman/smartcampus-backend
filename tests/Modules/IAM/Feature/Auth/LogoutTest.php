<?php

namespace Tests\Modules\IAM\Feature\Auth;

use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Infrastructure\Eloquent\IamSessions;
use Illuminate\Support\Facades\Cache;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class LogoutTest extends IamFeatureTestCase
{
    public function test_logout_revokes_current_passport_token_and_session(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'member',
            'email' => 'member@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => 'cccccccc-cccc-4ccc-8ccc-cccccccccccc',
            'name' => 'Portal Client',
        ]);

        $loginResponse = $this->postJson('/api/iam/auth/login', [
            'identifier' => 'member',
            'identifier_type' => 'username',
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
            'device_name' => 'Workstation',
        ]);

        $loginResponse->assertOk();
        $sessionId = (string) $loginResponse->json('data.session.id');
        $accessToken = (string) $loginResponse->json('data.access_token');
        $cacheService = app(IamCacheService::class);
        $cacheKey = $cacheService->userLoginCacheKey((string) $user->uid);

        self::assertTrue(Cache::has($cacheKey));

        $this->disablePermissionMiddleware();

        $response = $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->postJson('/api/iam/auth/logout', [
                'session_id' => $sessionId,
            ], [
                'X-Request-Id' => '22222222-2222-2222-2222-222222222222',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Logout processed successfully.')
            ->assertJsonPath('data.session.id', static fn (mixed $value): bool => (string) $value === $sessionId)
            ->assertJsonPath('data.tokens.0.type', 'access')
            ->assertJsonPath('data.tokens.0.revoked', true)
            ->assertJsonMissingPath('data.tokens.0.access_token.id')
            ->assertJsonMissingPath('data.tokens.0.refresh_token.id');

        $session = IamSessions::query()->findOrFail($sessionId);
        $storedAccessToken = Token::query()->firstOrFail();
        $refreshToken = RefreshToken::query()->firstOrFail();

        self::assertSame('revoked', $session->status);
        self::assertNotNull($session->revoked_at);
        self::assertTrue((bool) $storedAccessToken->revoked);
        self::assertTrue((bool) $refreshToken->revoked);
        self::assertFalse(Cache::has($cacheKey));
    }
}
