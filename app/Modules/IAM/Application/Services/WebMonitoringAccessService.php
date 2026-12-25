<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Contracts\Auth\Authenticatable;
use Laravel\Pulse\Http\Middleware\Authorize as PulseAuthorize;

final class WebMonitoringAccessService
{
    private const DEFAULT_MIDDLEWARE = [
        'horizon' => [],//['web', 'auth:web', 'iam.active:web', 'iam.web.superuser'],
        'pulse' => ['web', 'auth:web', 'iam.active:web', 'iam.web.superuser', PulseAuthorize::class],
    ];

    public function enabled(): bool
    {
        return (bool) config('iam.web_monitoring.enabled', true);
    }

    public function canAccessPackage(string $package, ?Authenticatable $user): bool
    {
        if (! $this->packageEnabled($package)) {
            return false;
        }

        if ($this->guestAccessEnabled($package)) {
            return true;
        }

        return $this->userCanAccess($user);
    }

    /**
     * @return array<int, string>
     */
    public function middlewareForPackage(string $package): array
    {
        $package = $this->normalizePackage($package);

        if (! $this->guestAccessEnabled($package)) {
            return self::DEFAULT_MIDDLEWARE[$package] ?? ['web'];
        }

        return match ($package) {
            'horizon' => ['web'],
            'pulse' => ['web', PulseAuthorize::class],
            default => ['web'],
        };
    }

    public function guestAccessEnabled(string $package): bool
    {
        $package = $this->normalizePackage($package);

        if (! $this->enabled() || ! $this->packageEnabled($package)) {
            return false;
        }

        if (! (bool) config('iam.web_monitoring.guest_access.enabled', false)) {
            return false;
        }

        if (! in_array($package, $this->guestAccessPackages(), true)) {
            return false;
        }

        if (! (bool) config('iam.web_monitoring.guest_access.local_only', true)) {
            return true;
        }

        return app()->environment(['local', 'development', 'dev']);
    }

    public function userCanAccess(?Authenticatable $user): bool
    {
        if (! $this->enabled() || ! $user instanceof IamUsers) {
            return false;
        }

        if (! $user->isActive() || $user->locked_at !== null) {
            return false;
        }

        $username = $this->normalizeNullableString($user->username);
        $email = $this->normalizeNullableString($user->email);
        $userType = $this->normalizeNullableString($user->user_type);

        if ((bool) ($user->is_system ?? false)) {
            return true;
        }

        if ($userType === 'super_admin') {
            return true;
        }

        if ($username !== null && in_array($username, $this->allowedUsernames(), true)) {
            return true;
        }

        if ($email !== null && in_array($email, $this->allowedEmails(), true)) {
            return true;
        }

        $user->loadMissing('roles');

        return $user->roles
            ->contains(static function (IamRoles $role): bool {
                $code = strtolower(trim((string) $role->code));

                return $code !== ''
                    && $role->isActive()
                    && in_array($code, config('iam.web_monitoring.superuser_role_codes', ['super_admin']), true);
            });
    }

    public function allowedUsernames(): array
    {
        return (array) config('iam.web_monitoring.allowed_usernames', []);
    }

    public function allowedEmails(): array
    {
        return (array) config('iam.web_monitoring.allowed_emails', []);
    }

    public function packageEnabled(string $package): bool
    {
        return (bool) config(sprintf('iam.web_monitoring.packages.%s.enabled', $this->normalizePackage($package)), false);
    }

    /**
     * @return array<int, string>
     */
    public function guestAccessPackages(): array
    {
        return array_values(array_filter(array_map(
            fn (mixed $value): string => $this->normalizePackage((string) $value),
            (array) config('iam.web_monitoring.guest_access.packages', [])
        )));
    }

    private function normalizePackage(string $package): string
    {
        return strtolower(trim($package));
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        $normalized = strtolower(trim((string) $value));

        return $normalized === '' ? null : $normalized;
    }
}
