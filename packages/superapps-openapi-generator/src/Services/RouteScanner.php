<?php

declare(strict_types=1);

namespace Superapps\OpenApiGenerator\Services;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;

final class RouteScanner
{
    /** @return list<Route> */
    public function forModule(string $module): array
    {
        $module = trim($module, '\\/ ');
        $moduleLower = str($module)->kebab()->toString();
        $moduleNamespaceNeedle = '\\Modules\\' . $module . '\\';
        $apiPrefix = trim((string) config('openapi-generator.api_prefix', 'api'), '/');
        $uriPrefix = $apiPrefix . '/' . $moduleLower;

        $routes = [];
        foreach (RouteFacade::getRoutes() as $route) {
            $action = $route->getActionName();
            $uri = trim($route->uri(), '/');

            if (str_contains($action, $moduleNamespaceNeedle) || str_starts_with($uri, $uriPrefix)) {
                foreach ($route->methods() as $method) {
                    if (in_array($method, ['HEAD', 'OPTIONS'], true)) {
                        continue;
                    }
                    $routes[] = $route;
                    break;
                }
            }
        }

        usort($routes, static fn (Route $a, Route $b): int => strcmp($a->uri(), $b->uri()));

        return $routes;
    }
}
