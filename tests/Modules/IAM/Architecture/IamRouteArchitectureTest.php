<?php

namespace Tests\Modules\IAM\Architecture;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

final class IamRouteArchitectureTest extends TestCase
{
    public function test_critical_iam_route_contracts_exist(): void
    {
        $expectations = [
            'iam.auth.login' => ['method' => 'POST', 'uri' => 'api/iam/auth/login', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\AuthController@login'],
            'iam.auth.verify-mfa' => ['method' => 'POST', 'uri' => 'api/iam/auth/verify-mfa', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\AuthController@verifyMfa'],
            'iam.auth.refresh' => ['method' => 'POST', 'uri' => 'api/iam/auth/refresh', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\OAuthTokenController@refresh'],
            'iam.oauth.tokens.refresh-legacy' => ['method' => 'POST', 'uri' => 'api/iam/oauth/tokens/refresh', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\OAuthTokenController@refresh'],
            'iam.sso.providers' => ['method' => 'GET', 'uri' => 'api/iam/sso/providers', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\SsoAuthController@providers'],
            'iam.sso.provider-callback' => ['method' => 'GET', 'uri' => 'api/iam/sso/{providerCode}/callback', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\SsoAuthController@callback'],
            'iam.auth.me' => ['method' => 'GET', 'uri' => 'api/iam/auth/me', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\AuthController@me'],
            'iam.auth.logout' => ['method' => 'POST', 'uri' => 'api/iam/auth/logout', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\AuthController@logout'],
            'iam.users.index' => ['method' => 'GET', 'uri' => 'api/iam/users', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\UserController@index'],
            'iam.users.show' => ['method' => 'GET', 'uri' => 'api/iam/users/{userId}', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\UserController@show'],
            'iam.users.store' => ['method' => 'POST', 'uri' => 'api/iam/users', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\UserController@store'],
            'iam.roles.index' => ['method' => 'GET', 'uri' => 'api/iam/roles', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\RoleController@index'],
            'iam.permissions.index' => ['method' => 'GET', 'uri' => 'api/iam/permissions', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\PermissionController@index'],
            'iam.oauth-clients.index' => ['method' => 'GET', 'uri' => 'api/iam/oauth-clients', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\OAuthClientController@index'],
            'iam.identity-providers.index' => ['method' => 'GET', 'uri' => 'api/iam/identity-providers', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\IdentityProviderController@index'],
            'iam.audit-events.index' => ['method' => 'GET', 'uri' => 'api/iam/audit-events', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\AuditEventController@index'],
            'iam.security-events.index' => ['method' => 'GET', 'uri' => 'api/iam/security-events', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\SecurityEventController@index'],
        ];

        foreach ($expectations as $name => $expectation) {
            $route = RouteFacade::getRoutes()->getByName($name);

            self::assertInstanceOf(Route::class, $route, sprintf('Expected IAM route `%s` to exist.', $name));
            self::assertContains($expectation['method'], $this->httpMethods($route), sprintf('Route `%s` changed HTTP method.', $name));
            self::assertSame($expectation['uri'], $route->uri(), sprintf('Route `%s` changed URI.', $name));
            self::assertSame($expectation['action'], $route->getActionName(), sprintf('Route `%s` changed controller action.', $name));
        }
    }

    public function test_critical_iam_web_monitoring_route_contracts_exist(): void
    {
        $expectations = [
            'iam.web.login' => ['method' => 'GET', 'uri' => 'iam/login', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\Web\\WebLoginController@showLoginForm'],
            'iam.web.login.attempt' => ['method' => 'POST', 'uri' => 'iam/login', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\Web\\WebLoginController@login'],
            'iam.web.logout' => ['method' => 'POST', 'uri' => 'iam/logout', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\Web\\WebLoginController@logout'],
            'iam.web.admin.dashboard' => ['method' => 'GET', 'uri' => 'iam/admin', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\Web\\MonitoringDashboardController@index'],
            'iam.web.admin.sentry' => ['method' => 'GET', 'uri' => 'iam/admin/sentry', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\Web\\SentryStatusController@show'],
            'iam.web.admin.sentry.test-event' => ['method' => 'POST', 'uri' => 'iam/admin/sentry/test-event', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\Web\\SentryStatusController@testEvent'],
            'iam.web.admin.uptime' => ['method' => 'GET', 'uri' => 'iam/admin/uptime', 'action' => 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\Web\\UptimeKumaStatusController@show'],
        ];

        foreach ($expectations as $name => $expectation) {
            $route = RouteFacade::getRoutes()->getByName($name);

            self::assertInstanceOf(Route::class, $route, sprintf('Expected IAM web route `%s` to exist.', $name));
            self::assertContains($expectation['method'], $this->httpMethods($route), sprintf('Route `%s` changed HTTP method.', $name));
            self::assertSame($expectation['uri'], $route->uri(), sprintf('Route `%s` changed URI.', $name));
            self::assertSame($expectation['action'], $route->getActionName(), sprintf('Route `%s` changed controller action.', $name));
        }
    }

    public function test_public_iam_routes_remain_public(): void
    {
        foreach ([
            'iam.auth.login',
            'iam.auth.verify-mfa',
            'iam.auth.refresh',
            'iam.oauth.tokens.refresh-legacy',
            'iam.sso.providers',
            'iam.sso.authorize',
            'iam.sso.redirect',
            'iam.sso.provider-callback',
            'iam.sso.provider-callback.mobile',
            'iam.sso.callback',
        ] as $name) {
            $middleware = $this->routeMiddleware($name);

            self::assertNotContains('auth:api', $middleware, sprintf('Public route `%s` must not require auth:api.', $name));
            self::assertNotContains('iam.active', $middleware, sprintf('Public route `%s` must not require iam.active.', $name));
        }
    }

    public function test_protected_iam_routes_remain_protected(): void
    {
        foreach ([
            'iam.auth.me',
            'iam.auth.logout',
            'iam.users.index',
            'iam.users.store',
        ] as $name) {
            $middleware = $this->routeMiddleware($name);

            self::assertContains('auth:api', $middleware, sprintf('Protected route `%s` must require auth:api.', $name));
            self::assertContains('iam.active', $middleware, sprintf('Protected route `%s` must require iam.active.', $name));
        }
    }

    public function test_protected_mutation_routes_keep_permission_middleware(): void
    {
        $expectations = [
            'iam.auth.logout' => 'permission:iam.auth.logout',
            'iam.users.store' => 'permission:iam.user.store',
            'iam.roles.permissions.update' => 'permission:iam.role.permissions.replace',
            'iam.oauth-clients.rotate-secret' => 'permission:iam.oauth_client.rotate_secret',
        ];

        foreach ($expectations as $name => $middleware) {
            self::assertContains($middleware, $this->routeMiddleware($name), sprintf('Protected route `%s` lost permission middleware `%s`.', $name, $middleware));
        }
    }

    public function test_guest_web_login_routes_remain_public(): void
    {
        foreach ([
            'iam.web.login',
            'iam.web.login.attempt',
        ] as $name) {
            $middleware = $this->routeMiddleware($name);

            self::assertNotContains('auth:web', $middleware, sprintf('Guest web route `%s` must not require auth:web.', $name));
            self::assertNotContains('iam.active:web', $middleware, sprintf('Guest web route `%s` must not require iam.active:web.', $name));
            self::assertNotContains('iam.web.superuser', $middleware, sprintf('Guest web route `%s` must not require iam.web.superuser.', $name));
        }
    }

    public function test_protected_web_monitoring_routes_remain_protected(): void
    {
        foreach ([
            'iam.web.logout',
            'iam.web.admin.dashboard',
            'iam.web.admin.sentry',
            'iam.web.admin.sentry.test-event',
            'iam.web.admin.uptime',
        ] as $name) {
            $middleware = $this->routeMiddleware($name);

            self::assertContains('auth:web', $middleware, sprintf('Protected web route `%s` must require auth:web.', $name));
            self::assertContains('iam.active:web', $middleware, sprintf('Protected web route `%s` must require iam.active:web.', $name));
            self::assertContains('iam.web.superuser', $middleware, sprintf('Protected web route `%s` must require iam.web.superuser.', $name));
        }
    }

    public function test_all_named_iam_routes_keep_expected_prefixes(): void
    {
        foreach (RouteFacade::getRoutes() as $route) {
            if (! $route instanceof Route) {
                continue;
            }

            $name = (string) $route->getName();

            if ($name === '' || ! str_starts_with($name, 'iam.')) {
                continue;
            }

            if (str_starts_with($name, 'iam.web.')) {
                self::assertTrue(str_starts_with($route->uri(), 'iam'), sprintf('Route `%s` no longer uses the iam prefix.', $name));

                continue;
            }

            self::assertTrue(str_starts_with($route->uri(), 'api/iam'), sprintf('Route `%s` no longer uses the api/iam prefix.', $name));
        }
    }

    /**
     * @return array<int, string>
     */
    private function httpMethods(Route $route): array
    {
        return array_values(array_filter(
            $route->methods(),
            static fn (string $method): bool => strtoupper($method) !== 'HEAD'
        ));
    }

    /**
     * @return array<int, string>
     */
    private function routeMiddleware(string $name): array
    {
        $route = RouteFacade::getRoutes()->getByName($name);
        self::assertInstanceOf(Route::class, $route, sprintf('Expected IAM route `%s` to exist.', $name));

        return $route->gatherMiddleware();
    }
}
