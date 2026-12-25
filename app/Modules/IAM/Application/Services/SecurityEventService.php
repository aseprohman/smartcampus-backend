<?php

namespace App\Modules\IAM\Application\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final class SecurityEventService
{
    public function __construct(
        private readonly IamMongoLogService $mongoLogs,
    ) {}

    public function log(
        string $eventType,
        string $action,
        string $status = 'success',
        ?string $actorId = null,
        ?string $entityType = null,
        ?string $entityId = null,
        array $metadata = [],
        ?string $summary = null,
        ?string $message = null,
    ): array {
        $event = [
            'event_id' => (string) Str::uuid(),
            'correlation_id' => $this->correlationId(),
            'actor_id' => $actorId,
            'actor_type' => $actorId !== null ? 'user' : null,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'event_type' => $eventType,
            'action' => $action,
            'status' => $status,
            'summary' => $summary ?? Str::headline(str_replace(['.', '_'], ' ', $action)),
            'message' => $message,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'occurred_at' => now(),
            'metadata' => $this->sanitize($metadata),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $this->afterCommitOrNow(function () use ($event): void {
            try {
                $this->mongoLogs->writeSecurityEventDetail($event);
            } catch (Throwable) {
                // Security event logging must not break the main write flow.
            }
        });

        return $event;
    }

    private function correlationId(): string
    {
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

        $generated = (string) Str::uuid();

        if ($request !== null) {
            $request->attributes->set('correlation_id', $generated);
            $request->attributes->set('iam.correlation_id', $generated);
        }

        return $generated;
    }

    private function afterCommitOrNow(callable $callback): void
    {
        if ((bool) config('audit.defer_until_commit', true)) {
            DB::afterCommit($callback);

            return;
        }

        $callback();
    }

    private function sanitize(array $payload): array
    {
        $maskedFields = array_map('strtolower', (array) config('audit.masking', []));
        $result = [];

        foreach ($payload as $key => $value) {
            $normalizedKey = strtolower((string) $key);

            if (in_array($normalizedKey, $maskedFields, true) || Str::contains($normalizedKey, ['password', 'token', 'secret', 'otp'])) {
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
