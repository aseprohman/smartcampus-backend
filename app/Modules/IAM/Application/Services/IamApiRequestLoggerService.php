<?php

namespace App\Modules\IAM\Application\Services;

use Illuminate\Support\Str;
use Throwable;

final class IamApiRequestLoggerService
{
    public function __construct(
        private readonly IamMongoLogService $mongoLogs,
    ) {}

    /**
     * @param  array<string, mixed>  $context
     */
    public function log(array $context): void
    {
        try {
            $correlationId = $this->correlationId($context['correlation_id'] ?? null);
            $statusCode = $this->normalizeInt($context['status_code'] ?? null);

            $payload = [
                'correlation_id' => $correlationId,
                'ts' => now()->toISOString(),
                'route_name' => $this->normalizeNullableString($context['route_name'] ?? null),
                'path' => $this->normalizeNullableString($context['path'] ?? null),
                'method' => $this->normalizeNullableString($context['method'] ?? null) ?? 'GET',
                'status' => $this->normalizeStatus($statusCode),
                'status_code' => $statusCode ?? 200,
                'duration_ms' => $this->normalizeInt($context['duration_ms'] ?? null),
                'request_size' => $this->formatSize($this->normalizeInt($context['request_size'] ?? null)),
                'response_size' => $this->formatSize($this->normalizeInt($context['response_size'] ?? null)),
                'actor_id' => $this->normalizeNullableString($context['actor_id'] ?? null),
                'actor_type' => $this->normalizeNullableString($context['actor_type'] ?? null),
                'ip' => $this->normalizeNullableString($context['ip'] ?? $context['ip_address'] ?? null),
                'user_agent' => $this->normalizeNullableString($context['user_agent'] ?? null),
            ];

            $this->mongoLogs->writeApiRequestLog($this->sanitize($payload));
        } catch (Throwable) {
            // API request logging must not break the response path.
        }
    }

    private function correlationId(mixed $value): string
    {
        $normalized = trim((string) $value);

        return $normalized !== '' ? $normalized : (string) Str::uuid();
    }

    private function normalizeStatus(mixed $statusCode): string
    {
        $code = $this->normalizeInt($statusCode) ?? 200;

        return match (true) {
            $code >= 500 => 'failed',
            $code >= 400 => 'blocked',
            default => 'success',
        };
    }

    private function formatSize(?int $bytes): ?string
    {
        if ($bytes === null || $bytes < 0) {
            return null;
        }

        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1024 * 1024) {
            return $this->formatUnit($bytes / 1024, 'KB');
        }

        return $this->formatUnit($bytes / (1024 * 1024), 'MB');
    }

    private function formatUnit(float $value, string $unit): string
    {
        $formatted = fmod($value, 1.0) === 0.0
            ? number_format($value, 0, '.', '')
            : rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');

        return $formatted.' '.$unit;
    }

    private function sanitize(array $payload): array
    {
        $maskedFields = array_map('strtolower', (array) config('audit.masking', []));
        $result = [];

        foreach ($payload as $key => $value) {
            $normalizedKey = strtolower((string) $key);

            if (
                in_array($normalizedKey, $maskedFields, true)
                || Str::contains($normalizedKey, [
                    'password',
                    'token',
                    'secret',
                    'otp',
                    'credential',
                    'authorization',
                    'authorization_code',
                    'provider_code',
                    'private_key',
                    'id_token',
                ])
            ) {
                $result[$key] = '[redacted]';

                continue;
            }

            if (is_array($value)) {
                $result[$key] = $this->sanitize($value);

                continue;
            }

            $result[$key] = $value;
        }

        return array_filter($result, static fn (mixed $value): bool => $value !== null);
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }

    private function normalizeInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return (int) $value;
        }

        return null;
    }
}
