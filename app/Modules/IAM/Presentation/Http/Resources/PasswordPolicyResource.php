<?php

namespace App\Modules\IAM\Presentation\Http\Resources;

use App\Core\Application\Http\Resources\BaseJsonResource;
use DateTimeInterface;
use Illuminate\Http\Request;

final class PasswordPolicyResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'code' => $this->resource->code,
            'name' => $this->resource->name,
            'description' => $this->resource->description,
            'min_length' => $this->resource->min_length,
            'max_length' => $this->resource->max_length,
            'require_uppercase' => (bool) $this->resource->require_uppercase,
            'require_lowercase' => (bool) $this->resource->require_lowercase,
            'require_numbers' => (bool) $this->resource->require_numbers,
            'require_symbols' => (bool) $this->resource->require_symbols,
            'password_history_count' => $this->resource->password_history_count,
            'min_age_days' => $this->resource->min_age_days,
            'max_age_days' => $this->resource->max_age_days,
            'lockout_attempts' => $this->resource->lockout_attempts,
            'lockout_duration_minutes' => $this->resource->lockout_duration_minutes,
            'status' => $this->resource->status,
            'is_default' => (bool) $this->resource->is_default,
            'metadata' => $this->normalizeJsonObject($this->resource->metadata),
            'created_at' => $this->formatDateTime($this->resource->created_at),
            'updated_at' => $this->formatDateTime($this->resource->updated_at),
            'deleted_at' => $this->formatDateTime($this->resource->deleted_at),
        ];
    }

    public function with(Request $request): array
    {
        return [];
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
