<?php

namespace App\Modules\IAM\Application\Services;

use Illuminate\Support\Facades\RateLimiter;

final readonly class IamLoginRateLimiter
{
    public function __construct(
        private IamRedisKeyFactory $keys,
        private ?IamCacheDiagnosticLogger $diagnostics = null,
    ) {}

    public function key(string $identifier, ?string $ipAddress = null): string
    {
        return $this->keys->loginRateLimitKey($identifier, $ipAddress);
    }

    public function tooManyAttempts(string $identifier, ?string $ipAddress = null): bool
    {
        return RateLimiter::tooManyAttempts($this->key($identifier, $ipAddress), $this->maxAttempts());
    }

    public function hit(string $identifier, ?string $ipAddress = null): int
    {
        return RateLimiter::hit($this->key($identifier, $ipAddress), $this->decaySeconds());
    }

    public function clear(string $identifier, ?string $ipAddress = null): void
    {
        RateLimiter::clear($this->key($identifier, $ipAddress));
    }

    public function attempts(string $identifier, ?string $ipAddress = null): int
    {
        return RateLimiter::attempts($this->key($identifier, $ipAddress));
    }

    public function availableIn(string $identifier, ?string $ipAddress = null): int
    {
        return RateLimiter::availableIn($this->key($identifier, $ipAddress));
    }

    public function recordBlocked(string $identifier, ?string $ipAddress = null, ?string $correlationId = null): void
    {
        $this->diagnostics?->recordRateLimitBlocked([
            'identifier_fingerprint' => hash('sha256', strtolower(trim($identifier))),
            'ip_fingerprint' => hash('sha256', trim((string) $ipAddress)),
            'correlation_id' => $correlationId,
            'cache_key' => $this->key($identifier, $ipAddress),
            'available_in' => $this->availableIn($identifier, $ipAddress),
        ]);
    }

    private function maxAttempts(): int
    {
        return max((int) config('iam.login.max_attempts', 5), 1);
    }

    private function decaySeconds(): int
    {
        return max((int) config('iam.login.decay_seconds', 900), 1);
    }
}
