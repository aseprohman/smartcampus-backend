<?php

namespace Tests\Modules\IAM\Feature\Web;

use Illuminate\Support\Facades\Gate;

final class MonitoringRouteAccessTest extends WebMonitoringFeatureTestCase
{
    protected function tearDown(): void
    {
        $this->setMonitoringGuestEnvironment(false, 'testing');

        parent::tearDown();
    }

    public function test_dashboard_sentry_and_uptime_require_superuser_web_access(): void
    {
        $user = $this->createWebUser();

        foreach (['/iam/admin', '/iam/admin/sentry', '/iam/admin/uptime'] as $path) {
            $this->actingAs($user, 'web')
                ->get($path)
                ->assertForbidden();

            auth('web')->logout();
        }
    }

    public function test_dashboard_sentry_and_uptime_allow_web_superuser(): void
    {
        $user = $this->createWebSuperuser();

        $this->actingAs($user, 'web')
            ->get('/iam/admin')
            ->assertOk()
            ->assertSee('Monitoring Dashboard');

        $this->actingAs($user, 'web')
            ->get('/iam/admin/sentry')
            ->assertOk()
            ->assertSee('Sentry Status');

        $this->actingAs($user, 'web')
            ->get('/iam/admin/uptime')
            ->assertOk()
            ->assertSee('Uptime Kuma Status');
    }

    public function test_horizon_and_pulse_require_web_superuser_gate(): void
    {
        $user = $this->createWebUser();

        $this->actingAs($user, 'web')
            ->get('/'.trim((string) config('horizon.path', 'horizon'), '/'))
            ->assertForbidden();

        $this->actingAs($user, 'web')
            ->get('/'.trim((string) config('pulse.path', 'pulse'), '/'))
            ->assertForbidden();
    }

    public function test_horizon_and_pulse_allow_web_superuser(): void
    {
        $user = $this->createWebSuperuser();

        self::assertTrue(Gate::forUser($user)->allows('viewHorizon'));

        $this->actingAs($user, 'web')
            ->get('/iam/admin')
            ->assertOk()
            ->assertSee('Open Horizon')
            ->assertSee('Pulse');
    }

    public function test_guest_can_access_horizon_and_pulse_when_local_guest_bypass_is_enabled(): void
    {
        $this->setMonitoringGuestEnvironment(true, 'local');

        $this->get('/'.trim((string) config('horizon.path', 'horizon'), '/'))
            ->assertOk();

        $this->get('/'.trim((string) config('pulse.path', 'pulse'), '/'))
            ->assertOk();
    }

    public function test_guest_cannot_access_horizon_and_pulse_when_bypass_is_disabled(): void
    {
        $this->setMonitoringGuestEnvironment(false, 'local');

        $this->get('/'.trim((string) config('horizon.path', 'horizon'), '/'))
            ->assertRedirect(route('iam.web.login'));

        $this->get('/'.trim((string) config('pulse.path', 'pulse'), '/'))
            ->assertRedirect(route('iam.web.login'));
    }

    public function test_guest_bypass_does_not_open_iam_admin_monitoring_routes(): void
    {
        $this->setMonitoringGuestEnvironment(true, 'local');

        foreach (['/iam/admin', '/iam/admin/sentry', '/iam/admin/uptime'] as $path) {
            $this->get($path)
                ->assertRedirect(route('iam.web.login'));
        }
    }

    public function test_guest_bypass_is_ignored_outside_local_like_environments(): void
    {
        $this->setMonitoringGuestEnvironment(true, 'production');

        $this->get('/'.trim((string) config('horizon.path', 'horizon'), '/'))
            ->assertRedirect(route('iam.web.login'));

        $this->get('/'.trim((string) config('pulse.path', 'pulse'), '/'))
            ->assertRedirect(route('iam.web.login'));
    }

    public function test_sentry_test_event_is_blocked_when_feature_flag_is_disabled(): void
    {
        config([
            'iam.web_monitoring.packages.sentry.test_event_enabled' => false,
        ]);

        $user = $this->createWebSuperuser();

        $this->actingAs($user, 'web')
            ->post('/iam/admin/sentry/test-event')
            ->assertForbidden();
    }

    public function test_dashboard_renders_safely_when_optional_packages_are_disabled(): void
    {
        config([
            'iam.web_monitoring.packages.horizon.enabled' => false,
            'iam.web_monitoring.packages.pulse.enabled' => false,
            'iam.web_monitoring.packages.sentry.dsn' => '',
            'iam.web_monitoring.packages.uptime_kuma.enabled' => false,
        ]);

        $user = $this->createWebSuperuser();

        $this->actingAs($user, 'web')
            ->get('/iam/admin')
            ->assertOk()
            ->assertSee('Disabled')
            ->assertSee('Sentry DSN is not configured.')
            ->assertSee('Uptime Kuma integration is disabled.');
    }

    private function setMonitoringGuestEnvironment(bool $enabled, string $appEnv): void
    {
        putenv('APP_ENV='.$appEnv);
        $_ENV['APP_ENV'] = $appEnv;
        $_SERVER['APP_ENV'] = $appEnv;

        putenv('IAM_WEB_MONITORING_GUEST_ACCESS_ENABLED='.($enabled ? 'true' : 'false'));
        $_ENV['IAM_WEB_MONITORING_GUEST_ACCESS_ENABLED'] = $enabled ? 'true' : 'false';
        $_SERVER['IAM_WEB_MONITORING_GUEST_ACCESS_ENABLED'] = $enabled ? 'true' : 'false';

        putenv('IAM_WEB_MONITORING_GUEST_ACCESS_LOCAL_ONLY=true');
        $_ENV['IAM_WEB_MONITORING_GUEST_ACCESS_LOCAL_ONLY'] = 'true';
        $_SERVER['IAM_WEB_MONITORING_GUEST_ACCESS_LOCAL_ONLY'] = 'true';

        putenv('IAM_WEB_MONITORING_GUEST_ACCESS_PACKAGES=horizon,pulse');
        $_ENV['IAM_WEB_MONITORING_GUEST_ACCESS_PACKAGES'] = 'horizon,pulse';
        $_SERVER['IAM_WEB_MONITORING_GUEST_ACCESS_PACKAGES'] = 'horizon,pulse';

        $this->refreshApplication();
    }
}
