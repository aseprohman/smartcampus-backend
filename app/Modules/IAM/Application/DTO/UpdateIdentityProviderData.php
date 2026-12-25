<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class UpdateIdentityProviderData
{
    public function __construct(
        public ?string $code = null,
        public ?string $name = null,
        public ?string $type = null,
        public ?string $status = null,
        public ?string $issuerUrl = null,
        public ?string $authorizationUrl = null,
        public ?string $tokenUrl = null,
        public ?string $userinfoUrl = null,
        public ?string $jwksUrl = null,
        public ?string $clientId = null,
        public ?string $clientSecret = null,
        public ?array $scopes = null,
        public ?array $attributeMapping = null,
        public ?array $metadata = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            code: array_key_exists('code', $data) ? self::lowercaseNullableString($data['code']) : null,
            name: self::nullableString($data['name'] ?? null),
            type: self::nullableString($data['type'] ?? null),
            status: self::nullableString($data['status'] ?? null),
            issuerUrl: self::nullableString($data['issuer_url'] ?? null),
            authorizationUrl: self::nullableString($data['authorization_url'] ?? null),
            tokenUrl: self::nullableString($data['token_url'] ?? null),
            userinfoUrl: self::nullableString($data['userinfo_url'] ?? null),
            jwksUrl: self::nullableString($data['jwks_url'] ?? null),
            clientId: self::nullableString($data['client_id'] ?? null),
            clientSecret: array_key_exists('client_secret', $data) ? self::nullableString($data['client_secret']) : null,
            scopes: array_key_exists('scopes', $data) ? self::stringArray($data['scopes']) : null,
            attributeMapping: array_key_exists('attribute_mapping', $data) ? self::arrayValue($data['attribute_mapping']) : null,
            metadata: array_key_exists('metadata', $data) ? self::arrayValue($data['metadata']) : null,
        );
    }

    private static function lowercaseNullableString(mixed $value): ?string
    {
        $value = self::nullableString($value);

        return $value === null ? null : strtolower($value);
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
