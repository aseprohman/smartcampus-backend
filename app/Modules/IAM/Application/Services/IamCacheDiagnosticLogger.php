<?php

namespace App\Modules\IAM\Application\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Throwable;

final readonly class IamCacheDiagnosticLogger
{
    public function __construct(
        private IamMongoLogService $mongoLogs,
    ) {}

    public function recordHit(string $area, array $metadata = []): void
    {
        $this->recordSampled('hit', $area, $metadata);
    }

    public function recordMiss(string $area, array $metadata = []): void
    {
        $this->recordSampled('miss', $area, $metadata);
    }

    public function recordInvalidationDispatched(array $targets, ?string $reason, ?string $correlationId): void
    {
        $this->recordAlways('invalidation_dispatched', 'permission_cache', [
            'targets' => $targets,
            'reason' => $reason,
            'correlation_id' => $correlationId,
        ]);
    }

    public function recordInvalidationCompleted(array $targets, ?string $reason, ?string $correlationId): void
    {
        $this->recordAlways('invalidation_completed', 'permission_cache', [
            'targets' => $targets,
            'reason' => $reason,
            'correlation_id' => $correlationId,
        ]);
    }

    public function recordRateLimitBlocked(array $metadata = []): void
    {
        $this->recordAlways('rate_limit_blocked', 'login', $metadata);
    }

    private function recordSampled(string $status, string $area, array $metadata): void
    {
        if (! $this->enabled()) {
            return;
        }

        if (! $this->shouldSample()) {
            return;
        }

        $this->write($status, $area, $metadata);
    }

    private function recordAlways(string $status, string $area, array $metadata): void
    {
        if (! $this->enabled()) {
            return;
        }

        $this->write($status, $area, $metadata);
    }

    private function write(string $status, string $area, array $metadata): void
    {
        try {
            $correlationId = trim((string) ($metadata['correlation_id'] ?? Str::uuid()));

            $this->mongoLogs->writeDiagnosticEvent([
                'event_id' => (string) Str::uuid(),
                'correlation_id' => $correlationId,
                'event_type' => 'diagnostic',
                'action' => 'iam.cache.'.$area.'.'.$status,
                'status' => $status,
                'summary' => Str::headline('iam cache '.$area.' '.$status),
                'metadata' => $this->sanitizeMetadata($metadata),
                'created_at' => now(),
            ]);
        } catch (Throwable) {
        }
    }

    private function enabled(): bool
    {
        return (bool) config('iam.cache_observability.enabled', false);
    }

    private function shouldSample(): bool
    {
        $rate = (float) config('iam.cache_observability.sample_rate', 0.05);

        if ($rate <= 0) {
            return false;
        }

        if ($rate >= 1) {
            return true;
        }

        return mt_rand() / mt_getrandmax() <= $rate;
    }

    private function sanitizeMetadata(array $metadata): array
    {
        $sanitized = $metadata;

        foreach (['redis_key', 'cache_key', 'key'] as $field) {
            $value = Arr::get($sanitized, $field);

            if (! is_string($value) || trim($value) === '') {
                continue;
            }

            Arr::set($sanitized, $field.'_fingerprint', hash('sha256', $value));
            unset($sanitized[$field]);
        }

        unset($sanitized['token'], $sanitized['password'], $sanitized['secret'], $sanitized['client_secret'], $sanitized['otp']);

        return $sanitized;
    }
}
