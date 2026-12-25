<?php

namespace App\Modules\IAM\Application\Services;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Domain\Contracts\SessionRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use App\Modules\IAM\Infrastructure\Eloquent\IamSessions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class SessionService
{
    public function __construct(
        private readonly TransactionManagerInterface $transactions,
        private readonly SessionRepositoryInterface $sessions,
    ) {}

    /**
     * @return array{session: Session, plain_token: string}
     */
    public function createSession(
        IamUsers $user,
        ?OAuthClient $client = null,
        array $context = [],
        ?int $expiresAtMinutes = null
    ): array {
        $context = $this->resolveContext($context);
        $plainToken = $this->generatePlainToken();
        $tokenHash = $this->hashToken($plainToken);
        $expiresAt = now()->addMinutes($expiresAtMinutes ?? $this->resolveSessionLifetime($context['remember_me'] ?? false));

        $session = $this->transactions->run(function () use ($user, $client, $context, $expiresAt, $tokenHash): IamSessions {
            $session = new IamSessions;
            $session->id_iam_users = $user->id;
            $session->id_oauth_clients = $client?->id;
            $session->token_hash = $tokenHash;
            $session->guard = $context['guard'];
            $session->status = 'active';
            $session->ip_address = $context['ip_address'];
            $session->user_agent = $context['user_agent'];
            $session->device_name = $context['device_name'];
            $session->last_activity_at = now();
            $session->expires_at = $expiresAt;
            $session->revoked_at = null;
            $session->correlation_id = $context['correlation_id'];
            $session->metadata = $this->sanitizeMetadata(array_filter([
                'remember_me' => $context['remember_me'] ?? false,
                'guard' => $context['guard'],
                'client_id' => $client?->id,
                'device_name' => $context['device_name'],
                'reason' => $context['reason'] ?? null,
            ], static fn (mixed $value): bool => $value !== null));
            $session->save();

            return $session;
        });

        return [
            'session' => $session,
            'plain_token' => $plainToken,
        ];
    }

    public function findActiveByPlainToken(string $plainToken): ?IamSessions
    {
        return $this->sessions->findActiveByTokenHash($this->hashToken($plainToken));
    }

    public function findByPlainToken(string $plainToken): ?IamSessions
    {
        return $this->sessions->findByTokenHash($this->hashToken($plainToken));
    }

    public function revoke(IamSessions|string $session, array $context = [], string $reason = 'manual'): IamSessions
    {
        $context = $this->resolveContext($context);

        return $this->transactions->run(function () use ($session, $context, $reason): IamSessions {
            $model = $this->resolveSession($session);

            if ($model->revoked_at !== null) {
                return $model;
            }

            $model->status = 'revoked';
            $model->revoked_at = now();
            $model->metadata = $this->mergeMetadata((array) ($model->metadata ?? []), [
                'revoked_reason' => $reason,
                'revoked_by' => $context['actor_id'],
            ]);
            $model->save();

            return $model;
        });
    }

    public function revokeByPlainToken(string $plainToken, array $context = [], string $reason = 'manual'): IamSessions
    {
        $session = $this->findByPlainToken($plainToken);

        if ($session === null) {
            throw new InvalidArgumentException('Session token not found.');
        }

        return $this->revoke($session, $context, $reason);
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{ip_address:?string,user_agent:?string,guard:string,device_name:?string,remember_me:bool,correlation_id:?string,actor_id:?string,reason:?string}
     */
    private function resolveContext(array $context): array
    {
        $guard = strtolower(trim((string) ($context['guard'] ?? request()?->input('guard', config('auth.defaults.guard', 'web')))));
        $deviceName = $this->normalizeNullableString($context['device_name'] ?? request()?->input('device_name'));

        return [
            'ip_address' => $this->normalizeNullableString($context['ip_address'] ?? request()?->ip()),
            'user_agent' => $this->normalizeNullableString($context['user_agent'] ?? request()?->userAgent()),
            'guard' => $guard !== '' ? $guard : 'web',
            'device_name' => $deviceName,
            'remember_me' => (bool) ($context['remember_me'] ?? request()?->boolean('remember_me', false) ?? false),
            'correlation_id' => $this->normalizeNullableString($context['correlation_id'] ?? request()?->headers?->get('X-Request-Id')),
            'actor_id' => $this->normalizeNullableString($context['actor_id'] ?? request()?->user()?->getAuthIdentifier()),
            'reason' => $this->normalizeNullableString($context['reason'] ?? null),
        ];
    }

    private function resolveSessionLifetime(bool $rememberMe): int
    {
        if ($rememberMe) {
            return (int) config('iam.session_remember_me_lifetime_minutes', 60 * 24 * 30);
        }

        return (int) config('iam.session_lifetime_minutes', (int) config('session.lifetime', 120));
    }

    private function generatePlainToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    private function resolveSession(IamSessions|string $session): IamSessions
    {
        if ($session instanceof IamSessions) {
            return $session;
        }

        if (ctype_digit($session)) {
            $found = $this->sessions->findById($session);

            if ($found instanceof IamSessions) {
                return $found;
            }
        }

        $found = $this->sessions->findByTokenHash($session);

        if ($found instanceof IamSessions) {
            return $found;
        }

        throw new InvalidArgumentException('Session not found.');
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    private function sanitizeMetadata(array $metadata): array
    {
        $result = [];

        foreach ($metadata as $key => $value) {
            $normalizedKey = strtolower((string) $key);

            if ($value === null) {
                continue;
            }

            if (Str::contains($normalizedKey, ['password', 'token', 'secret', 'otp'])) {
                $result[$key] = '[redacted]';

                continue;
            }

            $result[$key] = is_array($value) ? $this->sanitizeMetadata($value) : $value;
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function mergeMetadata(array $base, array $extra): array
    {
        return Arr::whereNotNull($this->sanitizeMetadata(array_merge($base, $extra)));
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }
}
