<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class CreateOAuthScopeData
{
    public function __construct(
        public ?string $code = null,
        public ?string $name = null,
        public ?string $description = null,
        public ?string $status = null,
        public ?bool $isDefault = null,
        public ?array $metadata = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            code: self::nullableLowercaseString($data['code'] ?? null),
            name: self::nullableString($data['name'] ?? null),
            description: self::nullableString($data['description'] ?? null),
            status: self::nullableLowercaseString($data['status'] ?? null),
            isDefault: array_key_exists('is_default', $data) ? self::nullableBool($data['is_default']) : null,
            metadata: array_key_exists('metadata', $data) ? self::arrayValue($data['metadata']) : null,
        );
    }

    private static function nullableLowercaseString(mixed $value): ?string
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

    private static function nullableBool(mixed $value): ?bool
    {
        if ($value === null || $value === '') {
            return null;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

        return $parsed ?? null;
    }

    private static function arrayValue(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }
}
