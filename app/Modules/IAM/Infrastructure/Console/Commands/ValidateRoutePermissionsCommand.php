<?php

namespace App\Modules\IAM\Infrastructure\Console\Commands;

use App\Modules\IAM\Domain\Contracts\RoutePermissionRepositoryInterface;
use Illuminate\Console\Command;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;

final class ValidateRoutePermissionsCommand extends Command
{
    protected $signature = 'iam:validate-route-permissions';

    protected $description = 'Validate protected IAM routes against route-permission bindings.';

    public function __construct(
        private readonly Router $router,
        private readonly RoutePermissionRepositoryInterface $routePermissions,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $routePrefix = trim((string) config('iam.route_prefix', 'api/iam'), '/');
        $publicRoutes = array_values((array) config('iam.public_route_names', []));
        $issues = [];

        foreach ($this->router->getRoutes() as $route) {
            if (! $route instanceof Route) {
                continue;
            }

            $uri = trim($route->uri(), '/');

            if ($uri === '' || ! str_starts_with($uri, $routePrefix)) {
                continue;
            }

            $name = (string) $route->getName();

            if ($name !== '' && in_array($name, $publicRoutes, true)) {
                continue;
            }

            $permissionMiddleware = collect($route->gatherMiddleware())
                ->first(static fn (string $middleware): bool => str_starts_with($middleware, 'permission:'));

            if (! is_string($permissionMiddleware)) {
                $issues[] = [
                    'type' => 'missing_permission_middleware',
                    'method' => implode('|', $this->httpMethods($route)),
                    'uri' => $uri,
                    'detail' => 'No permission middleware found on protected route.',
                ];
                continue;
            }

            $expectedPermission = strtolower(trim(substr($permissionMiddleware, strlen('permission:'))));

            foreach ($this->httpMethods($route) as $method) {
                $mapping = $this->routePermissions->findByMethodAndUriPattern($method, $uri);

                if ($mapping === null) {
                    $issues[] = [
                        'type' => 'missing_route_permission_binding',
                        'method' => $method,
                        'uri' => $uri,
                        'detail' => 'No route-permission binding found in iam_routes_permissions.',
                    ];
                    continue;
                }

                $mappedPermission = strtolower(trim((string) ($mapping->permission_code ?? '')));

                if ($mappedPermission !== $expectedPermission) {
                    $issues[] = [
                        'type' => 'permission_mismatch',
                        'method' => $method,
                        'uri' => $uri,
                        'detail' => sprintf(
                            'Middleware expects `%s` but route binding maps `%s`.',
                            $expectedPermission,
                            $mappedPermission === '' ? '[empty]' : $mappedPermission
                        ),
                    ];
                }
            }
        }

        if ($issues === []) {
            $this->info('All protected IAM routes have permission middleware and matching route-permission bindings.');

            return self::SUCCESS;
        }

        foreach ($issues as $issue) {
            $this->line(sprintf(
                '[%s] %s %s: %s',
                $issue['type'],
                $issue['method'],
                $issue['uri'],
                $issue['detail']
            ));
        }

        $this->newLine();
        $this->error(sprintf('Found %d IAM route-permission issue(s).', count($issues)));

        return self::FAILURE;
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
}
