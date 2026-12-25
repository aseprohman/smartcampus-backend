<?php

namespace App\Modules\IAM\Presentation\Http\Middleware;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Services\SecurityEventService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsureActiveAccount
{
    public function __construct(
        private SecurityEventService $securityEvents,
    ) {}

    public function handle(Request $request, Closure $next, string $guard = 'api'): Response
    {
        $user = $request->user();
        $guard = strtolower(trim($guard));

        if ($user === null) {
            if ($guard === 'web') {
                return redirect()->guest(route('iam.web.login'));
            }

            throw new ApiException('Unauthenticated.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        if ($this->isLocked($user)) {
            $this->logSecurityBoundary($request, $user, 'iam.account.locked_access_blocked', $guard);

            if ($guard === 'web') {
                return $this->denyWebAccess($request, 'Your account cannot access IAM monitoring.');
            }

            throw new ApiException('User account is locked.', 423, ErrorCode::FORBIDDEN->value);
        }

        if ($this->isInactive($user)) {
            $this->logSecurityBoundary($request, $user, 'iam.account.inactive_access_blocked', $guard);

            if ($guard === 'web') {
                return $this->denyWebAccess($request, 'Your account cannot access IAM monitoring.');
            }

            throw new ApiException('User account is not active.', 403, ErrorCode::FORBIDDEN->value);
        }

        return $next($request);
    }

    private function denyWebAccess(Request $request, string $message): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('iam.web.login')
            ->withErrors(['identifier' => $message]);
    }

    private function isLocked(mixed $user): bool
    {
        return data_get($user, 'locked_at') !== null;
    }

    private function isInactive(mixed $user): bool
    {
        if (data_get($user, 'deleted_at') !== null) {
            return true;
        }

        $status = data_get($user, 'status');

        return is_string($status) && strtolower(trim($status)) !== 'active';
    }

    private function logSecurityBoundary(Request $request, mixed $user, string $action, string $guard): void
    {
        $route = $request->route();

        $this->securityEvents->log(
            eventType: 'account',
            action: $action,
            status: 'blocked',
            actorId: $this->normalizeNullableString(data_get($user, 'id') ?? data_get($user, 'uuid')),
            metadata: array_filter([
                'route_name' => $route?->getName(),
                'route_uri' => $route?->uri(),
                'path' => $request->path(),
                'method' => strtoupper($request->method()),
                'guard' => $guard,
            ], static fn (mixed $value): bool => $value !== null && $value !== ''),
        );
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }
}
