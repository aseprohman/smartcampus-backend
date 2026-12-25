<?php

namespace App\Modules\IAM\Application\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Throwable;

final class IamIntegrationEventLoggerService
{
    public function __construct(
        private readonly IamMongoLogService $mongoLogs,
    ) {}

    public function log(
        string $action,
        string $status,
        ?string $providerCode = null,
        array $metadata = [],
        ?string $correlationId = null,
    ): void {
        try {
            $this->mongoLogs->writeIntegrationEvent([
                'event_id' => (string) Str::uuid(),
                'correlation_id' => $this->correlationId($correlationId),
                'event_type' => 'integration',
                'action' => $action,
                'status' => $status,
                'summary' => Str::headline(str_replace(['.', '_', '-'], ' ', $action)),
                'occurred_at' => now()->toISOString(),
                'metadata' => $this->sanitize(array_filter([
                    'provider' => [
                        'name' => $providerCode,
                    ],
                    ...$metadata,
                ], static fn (mixed $value): bool => $value !== null && $value !== [])),
            ]);
        } catch (Throwable) {
            // Integration logging must not alter the primary flow.
        }
    }

    private function correlationId(?string $correlationId): string
    {
        $normalized = trim((string) $correlationId);

        if ($normalized !== '') {
            return $normalized;
        }

        $request = request();

        foreach ([
            $request?->attributes?->get('iam.correlation_id'),
            $request?->attributes?->get('correlation_id'),
            $request?->headers?->get('X-Request-Id'),
            $request?->headers?->get('X-Correlation-Id'),
        ] as $candidate) {
            $normalized = trim((string) $candidate);

            if ($normalized !== '') {
                return $normalized;
            }
        }

        return (string) Str::uuid();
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

        return Arr::whereNotNull($result);
    }
}
