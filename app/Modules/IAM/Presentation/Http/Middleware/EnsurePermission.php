<?php

namespace App\Modules\IAM\Presentation\Http\Middleware;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Application\Exceptions\ForbiddenException;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\PermissionService;
use App\Modules\IAM\Application\Services\SecurityEventService;
use App\Modules\IAM\Domain\Contracts\RoutePermissionRepositoryInterface;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsurePermission
{
    public function __construct(
        private RoutePermissionRepositoryInterface $routePermissions,
        private IamCacheService $cacheService,
        private PermissionService $permissionService,
        private SecurityEventService $securityEvents,
    ) {}

    public function handle(Request $request, Closure $next, ?string $expectedPermissionCode = null): Response
    {
        $user = $request->user();

        if ($user === null) {
            throw new ApiException('Unauthenticated.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        // Logging out only revokes the authenticated actor's own session and
        // must remain available even when their business permissions change.
        if ($request->route()?->getName() === 'iam.auth.logout') {
            return $next($request);
        }

        $routePermission = $this->resolveRoutePermission($request);
        $expectedPermissionCode = $this->normalizePermissionCode($expectedPermissionCode);

        if (! is_array($routePermission) && $expectedPermissionCode !== null) {
            $this->logSecurityBoundary($request, $user->getAuthIdentifier(), 'iam.permission.route_not_configured', 'blocked', $expectedPermissionCode);
            throw new ForbiddenException('Route permission is not configured.');
        }

        $permissionCode = is_array($routePermission)
            ? $this->normalizePermissionCode($routePermission['permission_code'] ?? null)
            : null;

        if ($permissionCode === null && $expectedPermissionCode === null) {
            $this->logSecurityBoundary($request, $user->getAuthIdentifier(), 'iam.permission.route_not_configured', 'blocked');
            throw new ForbiddenException('Route permission is not configured.');
        }

        if ($permissionCode !== null && $expectedPermissionCode !== null && $permissionCode !== $expectedPermissionCode) {
            throw new ForbiddenException('Route permission does not match the configured middleware permission.');
        }

        $permissionCode ??= $expectedPermissionCode;

        $actorId = trim((string) $user->getAuthIdentifier());

        if ($actorId === '') {
            throw new ApiException('Unauthenticated.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        $allowed = $this->permissionService->allowsForUser(
            $user,
            (string) $permissionCode,
            $this->scopeContext($request, $routePermission, (string) $permissionCode)
        );

        if (! $allowed) {
            $this->logSecurityBoundary($request, $actorId, 'iam.permission.denied', 'blocked', (string) $permissionCode);
            throw new ForbiddenException('Forbidden.');
        }

        return $next($request);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveRoutePermission(Request $request): ?array
    {
        $method = strtoupper($request->method());

        foreach ($this->routePermissionCandidates($request) as $uriPattern) {
            $routePermission = $this->cacheService->routePermissionFromCatalog(
                $method,
                $uriPattern,
                fn (): array => $this->routePermissionCatalog(),
                (int) config('iam.route_permission_cache_ttl', 3600)
            );

            if (is_array($routePermission)) {
                return $routePermission;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function routePermissionCandidates(Request $request): array
    {
        $candidates = [];
        $route = $request->route();

        if ($route !== null && method_exists($route, 'uri')) {
            $candidates[] = trim((string) $route->uri());
        }

        $candidates[] = trim($request->path());
        $candidates[] = trim((string) $request->decodedPath());
        $candidates[] = trim((string) $request->route()?->uri());

        $candidates = array_values(array_unique(array_filter($candidates, static fn (string $candidate): bool => $candidate !== '')));

        return $candidates;
    }

    /**
     * @return array<string, mixed>
     */
    private function scopeContext(Request $request, ?array $routePermission, string $permissionCode): array
    {
        $route = $request->route();

        return array_filter([
            'method' => strtoupper($request->method()),
            'route_uri' => trim((string) $route?->uri()),
            'request_path' => trim($request->path()),
            'route_name' => $route?->getName(),
            'route_parameters' => $route?->parameters(),
            'permission_code' => $permissionCode,
            'permission_id' => $routePermission['permission_id'] ?? null,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function routePermissionCatalog(): array
    {
        return $this->routePermissions->paginate(['per_page' => 10000], 10000)->getCollection()
            ->mapWithKeys(function (mixed $routePermission): array {
                $method = strtoupper(trim((string) $routePermission->method));
                $uriPattern = trim((string) $routePermission->uri_pattern);

                if ($method === '' || $uriPattern === '') {
                    return [];
                }

                return [
                    $this->cacheService->normalizeRouteCatalogKey($method, $uriPattern) => [
                        'method' => $method,
                        'uri_pattern' => $uriPattern,
                        'permission_code' => strtolower(trim((string) $routePermission->permission_code)),
                        'permission_id' => $routePermission->id_iam_permissions !== null ? (string) $routePermission->id_iam_permissions : null,
                    ],
                ];
            })
            ->all();
    }

    private function normalizePermissionCode(mixed $value): ?string
    {
        $value = strtolower(trim((string) $value));

        return $value === '' ? null : $value;
    }

    private function logSecurityBoundary(Request $request, mixed $actorId, string $action, string $status, ?string $permissionCode = null): void
    {
        $route = $request->route();

        $this->securityEvents->log(
            eventType: 'permission',
            action: $action,
            status: $status,
            actorId: $this->normalizeNullableString($actorId),
            metadata: array_filter([
                'route_name' => $route?->getName(),
                'route_uri' => $route?->uri(),
                'path' => $request->path(),
                'method' => strtoupper($request->method()),
                'permission_code' => $permissionCode,
                'guard' => $request->route()?->gatherMiddleware() !== [] ? 'api' : null,
            ], static fn (mixed $value): bool => $value !== null && $value !== ''),
        );
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }
}
