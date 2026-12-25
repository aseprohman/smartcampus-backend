<?php

namespace App\Modules\IAM\Presentation\Http\Resources;

use App\Core\Application\Http\Resources\BaseJsonResource;
use DateTimeInterface;
use Illuminate\Http\Request;

final class IdentityProviderResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'code' => $this->resource->code,
            'name' => $this->resource->name,
            'type' => $this->resource->type,
            'status' => $this->resource->status,
            'issuer_url' => $this->resource->issuer_url,
            'authorization_url' => $this->resource->authorization_url,
            'token_url' => $this->resource->token_url,
            'userinfo_url' => $this->resource->userinfo_url,
            'jwks_url' => $this->resource->jwks_url,
            'client_id' => $this->resource->client_id,
            'scopes' => $this->normalizeJsonArray($this->resource->scopes),
            'attribute_mapping' => $this->normalizeJsonObject($this->resource->attribute_mapping),
            'metadata' => $this->normalizeJsonObject($this->resource->metadata),
            'created_at' => $this->formatDateTime($this->resource->created_at),
            'updated_at' => $this->formatDateTime($this->resource->updated_at),
            'deleted_at' => $this->formatDateTime($this->resource->deleted_at),
            'has_client_secret' => filled($this->resource->client_secret_encrypted),
        ];
    }

    public function with(Request $request): array
    {
        return [];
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
