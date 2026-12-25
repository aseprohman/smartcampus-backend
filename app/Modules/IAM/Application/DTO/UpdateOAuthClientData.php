<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class UpdateOAuthClientData
{
    public function __construct(
        public ?string $name = null,
        public ?string $description = null,
        public ?string $type = null,
        public ?string $status = null,
        public ?array $grantTypes = null,
        public ?array $redirectUris = null,
        public ?array $allowedOrigins = null,
        public ?array $scopes = null,
        public ?bool $pkceRequired = null,
        public ?string $expiresAt = null,
        public ?array $metadata = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: self::nullableString($data['name'] ?? null),
            description: self::nullableString($data['description'] ?? null),
            type: self::nullableString($data['type'] ?? null),
            status: self::nullableString($data['status'] ?? null),
            grantTypes: array_key_exists('grant_types', $data) ? self::stringArray($data['grant_types']) : null,
            redirectUris: array_key_exists('redirect_uris', $data) ? self::stringArray($data['redirect_uris']) : null,
            allowedOrigins: array_key_exists('allowed_origins', $data) ? self::stringArray($data['allowed_origins']) : null,
            scopes: array_key_exists('scopes', $data) ? self::stringArray($data['scopes']) : null,
            pkceRequired: array_key_exists('pkce_required', $data) ? (bool) $data['pkce_required'] : null,
            expiresAt: self::nullableString($data['expires_at'] ?? null),
            metadata: array_key_exists('metadata', $data) ? self::arrayValue($data['metadata']) : null,
        );
    }

    private static function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private static function stringArray(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn (mixed $value): string => trim((string) $value),
            $values
        ), static fn (string $value): bool => $value !== ''));
    }

    private static function arrayValue(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }
}
