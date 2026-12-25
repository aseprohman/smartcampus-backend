<?php

namespace App\Modules\IAM\Presentation\Http\Resources;

use App\Core\Application\Http\Resources\BaseJsonResource;
use DateTimeInterface;
use Illuminate\Http\Request;

final class SecurityEventResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->value('id') ?? $this->value('_id'),
            'event_id' => $this->value('event_id'),
            'correlation_id' => $this->value('correlation_id'),
            'actor_id' => $this->value('actor_id') ?? $this->value('actor.id'),
            'actor_type' => $this->value('actor_type') ?? $this->value('actor.type'),
            'entity_type' => $this->value('entity_type') ?? $this->value('entity.type'),
            'entity_id' => $this->value('entity_id') ?? $this->value('entity.id'),
            'event_type' => $this->value('event_type'),
            'action' => $this->value('action'),
            'status' => $this->value('status'),
            'summary' => $this->value('summary'),
            'message' => $this->value('message'),
            'ip_address' => $this->value('ip_address') ?? $this->value('source.ip_address'),
            'user_agent' => $this->value('user_agent') ?? $this->value('source.user_agent'),
            'metadata' => $this->normalizeJsonObject($this->value('metadata')),
            'occurred_at' => $this->formatDateTime($this->value('occurred_at') ?? $this->value('created_at')),
            'created_at' => $this->formatDateTime($this->value('created_at')),
            'updated_at' => $this->formatDateTime($this->value('updated_at')),
            'actor' => $this->formatActor(),
        ];
    }

    public function with(Request $request): array
    {
        return [];
    }

    private function formatActor(): ?array
    {
        $actor = $this->value('actor');

        if ($actor === null) {
            return null;
        }

        return [
            'id' => data_get($actor, 'id'),
            'username' => data_get($actor, 'username'),
            'email' => data_get($actor, 'email'),
            'status' => data_get($actor, 'status'),
            'user_type' => data_get($actor, 'user_type'),
            'is_system' => (bool) data_get($actor, 'is_system', false),
            'is_assignable' => (bool) data_get($actor, 'is_assignable', false),
        ];
    }

    private function value(string $key): mixed
    {
        return data_get($this->resource, $key);
    }

    private function normalizeJsonObject(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);

            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    private function formatDateTime(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }

        if (is_string($value) && $value !== '') {
            return $value;
        }

        return null;
    }
}
