<?php

namespace Tests\Modules\IAM\Feature\Auth;

use App\Modules\IAM\Application\Services\IamCacheService;
use Illuminate\Support\Facades\Cache;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class LogoutPermissionCacheInvalidationTest extends IamFeatureTestCase
{
    public function test_logout_invalidates_user_permission_cache_by_uid(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'logout-cache-user',
            'email' => 'logout-cache-user@example.test',
        ]);

        $loginResponse = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'password' => 'Secret123!',
            'device_name' => 'Logout Cache Device',
        ]);

        $loginResponse->assertOk();

        $cacheService = app(IamCacheService::class);
        $cacheKey = $cacheService->userLoginCacheKey((string) $user->uid);
        $accessToken = (string) $loginResponse->json('data.access_token');

        self::assertTrue(Cache::has($cacheKey));

        $this->disablePermissionMiddleware();

        $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->postJson('/api/iam/auth/logout', [
                'session_id' => $loginResponse->json('data.session.id'),
            ])
            ->assertOk();

        self::assertFalse(Cache::has($cacheKey));
    }
}
