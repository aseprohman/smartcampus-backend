<?php

namespace Tests\Modules\IAM\Feature\Web;

use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Infrastructure\Eloquent\IamSessions;
use Illuminate\Support\Facades\Cache;

final class WebLoginTest extends WebMonitoringFeatureTestCase
{
    public function test_valid_superuser_can_login_via_web_guard(): void
    {
        $user = $this->createWebSuperuser([
            'username' => 'web-superuser',
            'email' => 'web-superuser@example.test',
        ]);

        $this->post('/iam/login', [
            'identifier' => 'WEB-SUPERUSER',
            'password' => 'Secret123!',
            'remember' => '1',
        ])->assertRedirect(route('iam.web.admin.dashboard'));

        $this->assertAuthenticatedAs($user, 'web');
        $this->assertDatabaseHas('iam_sessions', [
            'user_id' => $user->id,
            'guard' => 'web',
            'status' => 'active',
        ]);
    }

    public function test_invalid_credentials_fail_with_generic_message(): void
    {
        $user = $this->createWebSuperuser([
            'username' => 'web-fail',
            'email' => 'web-fail@example.test',
        ]);

        $this->from(route('iam.web.login'))
            ->post('/iam/login', [
                'identifier' => $user->username,
                'password' => 'WrongPassword!',
            ])
            ->assertRedirect(route('iam.web.login'))
            ->assertSessionHasErrors([
                'identifier' => trans('auth.failed'),
            ]);

        $this->assertGuest('web');
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = $this->createWebSuperuser([
            'username' => 'web-inactive',
            'email' => 'web-inactive@example.test',
            'status' => 'inactive',
        ]);

        $this->from(route('iam.web.login'))
            ->post('/iam/login', [
                'identifier' => $user->username,
                'password' => 'Secret123!',
            ])
            ->assertRedirect(route('iam.web.login'))
            ->assertSessionHasErrors('identifier');

        $this->assertGuest('web');
    }

    public function test_locked_user_cannot_login(): void
    {
        $user = $this->createWebSuperuser([
            'username' => 'web-locked',
            'email' => 'web-locked@example.test',
            'locked_at' => now(),
        ]);

        $this->from(route('iam.web.login'))
            ->post('/iam/login', [
                'identifier' => $user->username,
                'password' => 'Secret123!',
            ])
            ->assertRedirect(route('iam.web.login'))
            ->assertSessionHasErrors('identifier');

        $this->assertGuest('web');
    }

    public function test_normal_user_cannot_access_monitoring_dashboard(): void
    {
        $user = $this->createWebUser();

        $this->actingAs($user, 'web')
            ->get('/iam/admin')
            ->assertForbidden();
    }

    public function test_logout_invalidates_web_session(): void
    {
        $user = $this->createWebSuperuser([
            'username' => 'web-logout',
            'email' => 'web-logout@example.test',
        ]);
        $cacheService = app(IamCacheService::class);
        $cacheService->rememberUserLoginSnapshot((string) $user->uid, static fn (): array => [
            'uid' => (string) $user->uid,
            'user_id' => (string) $user->id,
            'username' => (string) $user->username,
            'permissions' => ['iam.web.admin.dashboard'],
            'roles' => ['super_admin'],
            'scopes' => [],
            'menus' => [],
            'summary' => ['permission_codes' => ['iam.web.admin.dashboard']],
        ]);
        $cacheKey = $cacheService->userLoginCacheKey((string) $user->uid);

        $this->post('/iam/login', [
            'identifier' => $user->username,
            'password' => 'Secret123!',
        ])->assertRedirect(route('iam.web.admin.dashboard'));

        self::assertTrue(Cache::has($cacheKey));

        $session = IamSessions::query()
            ->where('user_id', $user->id)
            ->where('guard', 'web')
            ->latest('created_at')
            ->firstOrFail();

        $this->post('/iam/logout')
            ->assertRedirect(route('iam.web.login'));

        $this->assertGuest('web');
        $this->assertDatabaseHas('iam_sessions', [
            'id' => $session->id,
            'status' => 'revoked',
        ]);
        self::assertFalse(Cache::has($cacheKey));
    }
}
