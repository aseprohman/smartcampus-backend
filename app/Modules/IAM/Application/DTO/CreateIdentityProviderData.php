<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class CreateIdentityProviderData
{
    public function __construct(
        public string $code,
        public string $name,
        public string $type,
        public ?string $status = null,
        public ?string $issuerUrl = null,
        public ?string $authorizationUrl = null,
        public ?string $tokenUrl = null,
        public ?string $userinfoUrl = null,
        public ?string $jwksUrl = null,
        public ?string $clientId = null,
        public ?string $clientSecret = null,
        public array $scopes = [],
        public array $attributeMapping = [],
        public array $metadata = [],
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            code: self::lowercaseString($data['code']),
            name: (string) $data['name'],
            type: self::nullableString($data['type'] ?? null) ?? '',
            status: self::nullableString($data['status'] ?? null),
            issuerUrl: self::nullableString($data['issuer_url'] ?? null),
            authorizationUrl: self::nullableString($data['authorization_url'] ?? null),
            tokenUrl: self::nullableString($data['token_url'] ?? null),
            userinfoUrl: self::nullableString($data['userinfo_url'] ?? null),
            jwksUrl: self::nullableString($data['jwks_url'] ?? null),
            clientId: self::nullableString($data['client_id'] ?? null),
            clientSecret: self::nullableString($data['client_secret'] ?? null),
            scopes: self::stringArray($data['scopes'] ?? []),
            attributeMapping: self::arrayValue($data['attribute_mapping'] ?? []),
            metadata: self::arrayValue($data['metadata'] ?? []),
        );
    }

    private static function lowercaseString(mixed $value): string
    {
        return strtolower(trim((string) $value));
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
