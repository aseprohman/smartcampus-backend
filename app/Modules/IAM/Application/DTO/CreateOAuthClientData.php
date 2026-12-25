<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class CreateOAuthClientData
{
    public function __construct(
        public string $name,
        public ?string $description = null,
        public ?string $type = null,
        public ?string $status = null,
        public array $grantTypes = [],
        public array $redirectUris = [],
        public array $allowedOrigins = [],
        public array $scopes = [],
        public bool $pkceRequired = false,
        public ?string $expiresAt = null,
        public array $metadata = [],
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) $data['name'],
            description: self::nullableString($data['description'] ?? null),
            type: self::nullableString($data['type'] ?? null),
            status: self::nullableString($data['status'] ?? null),
            grantTypes: self::stringArray($data['grant_types'] ?? []),
            redirectUris: self::stringArray($data['redirect_uris'] ?? []),
            allowedOrigins: self::stringArray($data['allowed_origins'] ?? []),
            scopes: self::stringArray($data['scopes'] ?? []),
            pkceRequired: (bool) ($data['pkce_required'] ?? false),
            expiresAt: self::nullableString($data['expires_at'] ?? null),
            metadata: self::arrayValue($data['metadata'] ?? []),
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
