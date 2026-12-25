<?php

namespace App\Modules\IAM\Application\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final class IamAuditLoggerService
{
    public function __construct(
        private readonly IamMongoLogService $mongoLogs,
    ) {}

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $metadata
     */
    public function recordMutation(
        string $action,
        Model|string $entity,
        ?array $before,
        ?array $after,
        array $context = [],
        array $metadata = [],
        string $status = 'success',
        ?string $summary = null,
        ?string $message = null,
    ): array {
        $changes = $this->diff($before, $after);
        if ($changes !== []) {
            $metadata['changes'] = $changes;
        }

        $entityType = $context['entity_type'] ?? null;
        $entityId = $context['entity_id'] ?? null;

        if ($entity instanceof Model) {
            $entityType ??= Str::singular($entity->getTable());
            $entityId ??= (string) $entity->getKey();
        } else {
            $entityType ??= $entity;
        }

        return $this->log(
            action: $action,
            actorId: $context['actor_id'] ?? null,
            entityType: $entityType,
            entityId: $entityId,
            before: $before,
            after: $after,
            metadata: $metadata,
            status: $status,
            summary: $summary,
            message: $message,
        );
    }

    public function log(
        string $action,
        ?string $actorId = null,
        ?string $entityType = null,
        ?string $entityId = null,
        ?array $before = null,
        ?array $after = null,
        array $metadata = [],
        string $status = 'success',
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
            'event_type' => 'audit',
            'action' => $action,
            'status' => $status,
            'summary' => $summary ?? Str::headline(str_replace(['.', '_'], ' ', $action)),
            'message' => $message,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'occurred_at' => now(),
            'before' => $this->sanitize($before ?? []),
            'after' => $this->sanitize($after ?? []),
            'metadata' => $this->sanitize($metadata),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $this->afterCommitOrNow(function () use ($event): void {
            try {
                $this->mongoLogs->writeAuditDetail($event);
            } catch (Throwable) {
                // Audit detail logging must not break the main write flow.
            }
        });

        return $event;
    }

    /**
     * @param  array<int, string>  $except
     * @return array<string, mixed>
     */
    public function snapshotModel(Model $model, array $except = []): array
    {
        return $this->sanitize(Arr::except($model->attributesToArray(), $except));
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @return array<string, mixed>
     */
    public function diff(?array $before, ?array $after): array
    {
        if ($before === null || $after === null) {
            return [];
        }

        return $this->diffRecursive($before, $after);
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

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, mixed>
     */
    private function diffRecursive(array $before, array $after): array
    {
        $changes = [];

        foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $key) {
            $beforeValue = $before[$key] ?? null;
            $afterValue = $after[$key] ?? null;

            if (is_array($beforeValue) && is_array($afterValue)) {
                if (array_is_list($beforeValue) || array_is_list($afterValue)) {
                    if ($beforeValue !== $afterValue) {
                        $changes[$key] = [
                            'before' => $beforeValue,
                            'after' => $afterValue,
                        ];
                    }

                    continue;
                }

                $nestedChanges = $this->diffRecursive($beforeValue, $afterValue);
                if ($nestedChanges !== []) {
                    $changes[$key] = $nestedChanges;
                }

                continue;
            }

            if ($beforeValue !== $afterValue) {
                $changes[$key] = [
                    'before' => $beforeValue,
                    'after' => $afterValue,
                ];
            }
        }

        return $changes;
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
