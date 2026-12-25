<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class UpdateAccessScopeTypeData
{
    public function __construct(
        public ?string $code = null,
        public ?string $name = null,
        public ?string $description = null,
        public ?string $status = null,
        public ?int $sortOrder = null,
        public ?array $metadata = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            code: self::nullableLowercaseString($data['code'] ?? null),
            name: self::nullableString($data['name'] ?? null),
            description: self::nullableString($data['description'] ?? null),
            status: self::nullableLowercaseString($data['status'] ?? null),
            sortOrder: self::nullableInt($data['sort_order'] ?? null),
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

    private static function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private static function arrayValue(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }
}
