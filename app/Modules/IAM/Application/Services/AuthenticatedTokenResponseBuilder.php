<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Application\DTO\PassportTokenResult;
use App\Modules\IAM\Infrastructure\Eloquent\IamSessions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;

final readonly class AuthenticatedTokenResponseBuilder
{
    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    public function build(
        IamUsers $user,
        ?PassportTokenResult $tokenResult,
        ?IamSessions $session = null,
        string $status = 'authenticated',
        array $extra = []
    ): array {
        return array_merge([
            'status' => $status,
            'user' => $this->serializeUser($user),
            'token_type' => $tokenResult?->tokenType,
            'access_token' => $tokenResult?->accessToken,
            'refresh_token' => $tokenResult?->refreshToken,
            'expires_in' => $tokenResult?->expiresIn,
            'session' => $session instanceof IamSessions ? $this->serializeSession($session) : null,
            'challenge' => null,
        ], $extra);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeUser(IamUsers $user): array
    {
        return [
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'status' => $user->status,
            'must_change_password' => (bool) $user->must_change_password,
            'last_login_at' => $user->last_login_at?->toISOString(),
            'locked_at' => $user->locked_at?->toISOString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSession(IamSessions $session): array
    {
        return [
            'id' => $session->id,
            'guard' => $session->guard,
            'status' => $session->status,
            'device_name' => $session->device_name,
            'expires_at' => $session->expires_at?->toISOString(),
        ];
    }
}
