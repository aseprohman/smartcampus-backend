<?php

namespace App\Modules\IAM\Presentation\Http\Resources;

use App\Core\Application\Http\Resources\BaseJsonResource;
use DateTimeInterface;
use Illuminate\Http\Request;

final class SessionResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'user_id' => $this->resource->id_iam_users,
            'client_id' => $this->resource->id_oauth_clients,
            'guard' => $this->resource->guard,
            'status' => $this->resource->status,
            'ip_address' => $this->resource->ip_address,
            'user_agent' => $this->resource->user_agent,
            'device_name' => $this->resource->device_name,
            'last_activity_at' => $this->formatDateTime($this->resource->last_activity_at),
            'expires_at' => $this->formatDateTime($this->resource->expires_at),
            'revoked_at' => $this->formatDateTime($this->resource->revoked_at),
            'correlation_id' => $this->resource->correlation_id,
            'metadata' => $this->normalizeJsonObject($this->resource->metadata),
            'is_active' => $this->isActive(),
            'is_revoked' => $this->resource->revoked_at !== null,
            'is_expired' => $this->isExpired(),
            'created_at' => $this->formatDateTime($this->resource->created_at),
            'updated_at' => $this->formatDateTime($this->resource->updated_at),
            'user' => $this->whenLoaded('user', fn (): ?array => $this->formatUser()),
            'client' => $this->whenLoaded('client', fn (): ?array => $this->formatClient()),
        ];
    }

    public function with(Request $request): array
    {
        return [];
    }

    private function formatUser(): ?array
    {
        $user = $this->resource->user;

        if ($user === null) {
            return null;
        }

        return [
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'status' => $user->status,
            'user_type' => $user->user_type,
            'is_system' => (bool) $user->is_system,
            'is_assignable' => (bool) $user->is_assignable,
        ];
    }

    private function formatClient(): ?array
    {
        $client = $this->resource->client;

        if ($client === null) {
            return null;
        }

        return [
            'id' => $client->id,
            'client_id' => $client->id,
            'name' => $client->name,
            'description' => $client->description,
            'type' => $client->type,
            'status' => $client->status,
            'pkce_required' => (bool) $client->pkce_required,
            'is_active' => $client->status === 'active' && $client->revoked_at === null && ! $this->isClientExpired($client->expires_at),
        ];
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
            return $expiresAt <= now();
        }

        if (is_string($expiresAt) && $expiresAt !== '') {
            $timestamp = strtotime($expiresAt);

            return $timestamp !== false && $timestamp <= now()->timestamp;
        }

        return false;
    }

    private function isClientExpired(mixed $expiresAt): bool
    {
        if ($expiresAt instanceof DateTimeInterface) {
            return $expiresAt <= now();
        }

        if (is_string($expiresAt) && $expiresAt !== '') {
            $timestamp = strtotime($expiresAt);

            return $timestamp !== false && $timestamp <= now()->timestamp;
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
