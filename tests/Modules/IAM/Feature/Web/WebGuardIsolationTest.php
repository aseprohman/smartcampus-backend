<?php

namespace Tests\Modules\IAM\Feature\Web;

use Laravel\Passport\Token;

final class WebGuardIsolationTest extends WebMonitoringFeatureTestCase
{
    public function test_api_bearer_guard_does_not_grant_access_to_web_monitoring_route(): void
    {
        $this->withHeader('Authorization', 'Bearer fake-monitoring-token')
            ->get('/iam/admin')
            ->assertRedirect(route('iam.web.login'));
    }

    public function test_web_session_login_does_not_change_existing_api_guard_behavior(): void
    {
        $user = $this->createWebSuperuser([
            'username' => 'web-session-user',
            'email' => 'web-session-user@example.test',
        ]);
        $passportTokenCountBefore = Token::query()->count();

        $this->post('/iam/login', [
            'identifier' => $user->username,
            'password' => 'Secret123!',
        ])->assertRedirect(route('iam.web.admin.dashboard'));

        $this->assertAuthenticatedAs($user, 'web');
        self::assertSame($passportTokenCountBefore, Token::query()->count(), 'Web monitoring login must not mint Passport access tokens.');
    }

    public function test_unauthenticated_user_is_redirected_from_monitoring_dashboard(): void
    {
        $this->get('/iam/admin')
            ->assertRedirect(route('iam.web.login'));
    }

    public function test_guest_can_view_web_login_page(): void
    {
        $this->get('/iam/login')
            ->assertOk()
            ->assertSee('Sign in to monitoring');
    }
}
