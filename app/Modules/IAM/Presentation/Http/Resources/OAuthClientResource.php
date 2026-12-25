<?php

namespace App\Modules\IAM\Presentation\Http\Resources;

use App\Core\Application\Http\Resources\BaseJsonResource;
use DateTimeInterface;
use Illuminate\Http\Request;

final class OAuthClientResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'client_id' => $this->resource->id,
            'name' => $this->resource->name,
            'description' => $this->resource->description,
            'type' => $this->resource->type,
            'status' => $this->resource->status,
            'grant_types' => $this->normalizeJsonArray($this->resource->grant_types),
            'redirect_uris' => $this->normalizeJsonArray($this->resource->redirect_uris),
            'allowed_origins' => $this->normalizeJsonArray($this->resource->allowed_origins),
            'scopes' => $this->normalizeScopeCodes(),
            'scope_details' => [],
            'pkce_required' => (bool) $this->resource->pkce_required,
            'revoked_at' => $this->formatDateTime($this->resource->revoked_at),
            'expires_at' => $this->formatDateTime($this->resource->expires_at),
            'is_active' => $this->isActive(),
            'is_revoked' => (bool) ($this->resource->revoked ?? false),
            'is_expired' => $this->isExpired(),
            'created_at' => $this->formatDateTime($this->resource->created_at),
            'updated_at' => $this->formatDateTime($this->resource->updated_at),
            'deleted_at' => $this->formatDateTime($this->resource->deleted_at),
            'has_client_secret' => filled($this->resource->secret),
        ];
    }

    public function with(Request $request): array
    {
        return [];
    }

    private function normalizeScopeCodes(): array
    {
        return $this->normalizeJsonArray($this->resource->scopes);
    }

    private function normalizeJsonArray(mixed $value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }

        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);

            if (is_array($decoded)) {
                return array_values($decoded);
            }
        }

        return [];
    }

    private function isActive(): bool
    {
        return $this->resource->status === 'active'
            && $this->resource->revoked_at === null
            && ! $this->isExpired();
    }

    private function isExpired(): bool
    {
        $expiresAt = $this->resource->expires_at;

        if ($expiresAt instanceof DateTimeInterface) {
            return $expiresAt < now();
        }

        if (is_string($expiresAt) && $expiresAt !== '') {
            return strtotime($expiresAt) !== false && strtotime($expiresAt) < now()->timestamp;
        }

        return false;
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
