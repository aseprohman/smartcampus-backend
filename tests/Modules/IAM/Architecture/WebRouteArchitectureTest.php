<?php

namespace Tests\Modules\IAM\Architecture;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Laravel\Pulse\Http\Middleware\Authorize;
use Tests\TestCase;

final class WebRouteArchitectureTest extends TestCase
{
    protected function tearDown(): void
    {
        $this->setMonitoringGuestEnvironment(false, 'testing');

        parent::tearDown();
    }

    public function test_all_iam_admin_routes_use_web_guard_boundary(): void
    {
        $violations = [];

        foreach (RouteFacade::getRoutes() as $route) {
            if (! $route instanceof Route || ! str_starts_with($route->uri(), 'iam/admin')) {
                continue;
            }

            $middleware = $route->gatherMiddleware();

            foreach (['web', 'auth:web', 'iam.active:web', 'iam.web.superuser'] as $required) {
                if (in_array($required, $middleware, true)) {
                    continue;
                }

                $violations[] = sprintf('%s missing `%s`.', (string) $route->getName(), $required);
            }
        }

        self::assertSame([], $violations, 'IAM admin monitoring routes must stay behind the web guard boundary.');
    }

    public function test_horizon_and_pulse_routes_stay_on_web_guard_boundary(): void
    {
        self::assertSame(
            ['web', 'auth:web', 'iam.active:web', 'iam.web.superuser'],
            array_values(config('horizon.middleware', [])),
            'Horizon must inherit the IAM web monitoring middleware boundary.'
        );

        self::assertSame(
            ['web', 'auth:web', 'iam.active:web', 'iam.web.superuser', Authorize::class],
            array_values(config('pulse.middleware', [])),
            'Pulse must inherit the IAM web monitoring middleware boundary.'
        );

        $this->assertRouteGroupExists('horizon/', 'horizon');
        $this->assertRouteGroupExists(trim((string) config('pulse.path', 'pulse'), '/'), 'pulse');
    }

    public function test_horizon_and_pulse_routes_allow_guest_boundary_only_when_local_bypass_is_enabled(): void
    {
        $this->setMonitoringGuestEnvironment(true, 'local');

        self::assertSame(
            ['web'],
            array_values(config('horizon.middleware', [])),
            'Horizon guest bypass must reduce middleware to web only in local/dev mode.'
        );

        self::assertSame(
            ['web', Authorize::class],
            array_values(config('pulse.middleware', [])),
            'Pulse guest bypass must keep web and Pulse authorize middleware in local/dev mode.'
        );
    }

    public function test_horizon_and_pulse_guest_bypass_is_ignored_outside_local_like_environments(): void
    {
        $this->setMonitoringGuestEnvironment(true, 'production');

        self::assertSame(
            ['web', 'auth:web', 'iam.active:web', 'iam.web.superuser'],
            array_values(config('horizon.middleware', [])),
            'Horizon guest bypass must stay disabled outside local/dev mode.'
        );

        self::assertSame(
            ['web', 'auth:web', 'iam.active:web', 'iam.web.superuser', Authorize::class],
            array_values(config('pulse.middleware', [])),
            'Pulse guest bypass must stay disabled outside local/dev mode.'
        );
    }

    public function test_api_iam_routes_remain_under_api_prefix(): void
    {
        $violations = [];

        foreach (RouteFacade::getRoutes() as $route) {
            if (! $route instanceof Route) {
                continue;
            }

            $name = (string) $route->getName();

            if ($name === '' || ! str_starts_with($name, 'iam.') || str_starts_with($name, 'iam.web.')) {
                continue;
            }

            if (str_starts_with($route->uri(), 'api/iam')) {
                continue;
            }

            $violations[] = sprintf('%s => %s', $name, $route->uri());
        }

        self::assertSame([], $violations, 'API IAM routes must remain under the api/iam prefix.');
    }

    public function test_iam_routes_do_not_use_duplicate_names(): void
    {
        $names = [];
        $duplicates = [];

        foreach (RouteFacade::getRoutes() as $route) {
            if (! $route instanceof Route) {
                continue;
            }

            $name = (string) $route->getName();

            if ($name === '' || ! str_starts_with($name, 'iam.')) {
                continue;
            }

            if (! isset($names[$name])) {
                $names[$name] = $route->uri();

                continue;
            }

            $duplicates[] = sprintf('%s => [%s, %s]', $name, $names[$name], $route->uri());
        }

        self::assertSame([], $duplicates, 'IAM route names must stay unique across API and web surfaces.');
    }

    public function test_skipped_monitoring_feature_routes_do_not_exist(): void
    {
        $blockedPrefixes = [
            'iam/admin/redis',
            'iam/admin/queue-control',
            'iam/admin/jobs',
            'iam/admin/permissions',
        ];
        $found = [];

        foreach (RouteFacade::getRoutes() as $route) {
            if (! $route instanceof Route) {
                continue;
            }

            $uri = trim($route->uri(), '/');

            if (! $this->matchesAnyPrefix($uri, $blockedPrefixes)) {
                continue;
            }

            $found[] = $uri;
        }

        self::assertSame([], $found, 'Skipped monitoring routes must not be introduced by this task pack.');
    }

    /**
     * @param  array<int, string>  $prefixes
     */
    private function matchesAnyPrefix(string $uri, array $prefixes): bool
    {
        foreach ($prefixes as $prefix) {
            if ($prefix !== '' && str_starts_with($uri, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function assertRouteGroupExists(string $uriPrefix, string $middlewareAlias): void
    {
        foreach (RouteFacade::getRoutes() as $route) {
            if (! $route instanceof Route) {
                continue;
            }

            $uri = trim($route->uri(), '/');

            if ($uriPrefix !== '' && ! str_starts_with($uri, trim($uriPrefix, '/'))) {
                continue;
            }

            self::assertContains($middlewareAlias, $route->gatherMiddleware(), sprintf('Expected route `%s` to stay on middleware group `%s`.', $uri, $middlewareAlias));

            return;
        }

        self::fail(sprintf('Expected at least one route under `%s`.', trim($uriPrefix, '/')));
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
