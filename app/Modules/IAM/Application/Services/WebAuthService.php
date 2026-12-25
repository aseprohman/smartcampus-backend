<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final class WebAuthService
{
    private const SESSION_KEY = 'iam.web_session_id';

    public function __construct(
        private readonly SessionService $sessions,
        private readonly WebMonitoringAccessService $access,
        private readonly UserPermissionCacheInvalidationService $permissionCacheInvalidator,
    ) {}

    public function login(Request $request, string $identifier, string $password, bool $remember = false): IamUsers
    {
        $user = (new IamUsers)->findForPassport($identifier);

        //dd($user);
        if (! $user instanceof IamUsers || ! $user->validateForPassportPasswordGrant($password) || ! $this->access->userCanAccess($user)) {
            throw $this->invalidCredentials();
        }

        Auth::guard('web')->login($user, false);
        $request->session()->regenerate();

        $user->forceFill([
            'last_login_at' => now(),
        ])->save();

        $session = $this->sessions->createSession($user, null, [
            'guard' => 'web',
            'remember_me' => $remember,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'device_name' => 'web-monitoring',
            'correlation_id' => (string) ($request->headers->get('X-Request-Id') ?? ''),
            'reason' => 'web_monitoring_login',
        ]);

        $request->session()->put(self::SESSION_KEY, $session['session']->id);

        return $user;
    }

    public function logout(Request $request): void
    {
        $user = $request->user();
        $uid = $user instanceof IamUsers ? trim((string) $user->uid) : null;
        $sessionId = $request->session()->pull(self::SESSION_KEY);

        if (is_string($sessionId) && $sessionId !== '') {
            try {
                $this->sessions->revoke($sessionId, [
                    'guard' => 'web',
                    'actor_id' => $user?->getAuthIdentifier(),
                    'reason' => 'web_monitoring_logout',
                ], 'web_monitoring_logout');
            } catch (\Throwable) {
                // Best-effort metadata cleanup; logout must still complete.
            }
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $this->permissionCacheInvalidator->invalidateByUid($uid);
    }

    private function invalidCredentials(): ValidationException
    {
        return ValidationException::withMessages([
            'identifier' => [trans('auth.failed')],
        ]);
    }
}
