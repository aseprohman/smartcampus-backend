<?php

declare(strict_types=1);

namespace Superapps\OpenApiGenerator\Services;

use Illuminate\Routing\Route;

final class PermissionExtractor
{
    public function fromRoute(Route $route): ?string
    {
        foreach ($route->gatherMiddleware() as $middleware) {
            if (! is_string($middleware)) {
                continue;
            }

            if (str_starts_with($middleware, 'permission:')) {
                return trim(substr($middleware, strlen('permission:')));
            }

            if (str_contains($middleware, 'EnsurePermission') && str_contains($middleware, ':')) {
                return trim(substr($middleware, strpos($middleware, ':') + 1));
            }
        }

        return null;
    }
}
