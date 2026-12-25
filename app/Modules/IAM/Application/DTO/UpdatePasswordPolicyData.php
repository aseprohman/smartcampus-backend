<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class UpdatePasswordPolicyData
{
    public function __construct(
        public ?string $code = null,
        public ?string $name = null,
        public ?string $description = null,
        public ?int $minLength = null,
        public ?int $maxLength = null,
        public ?bool $requireUppercase = null,
        public ?bool $requireLowercase = null,
        public ?bool $requireNumbers = null,
        public ?bool $requireSymbols = null,
        public ?int $passwordHistoryCount = null,
        public ?int $minAgeDays = null,
        public ?int $maxAgeDays = null,
        public ?int $lockoutAttempts = null,
        public ?int $lockoutDurationMinutes = null,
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
            minLength: self::nullableInt($data['min_length'] ?? null),
            maxLength: self::nullableInt($data['max_length'] ?? null),
            requireUppercase: array_key_exists('require_uppercase', $data) ? self::nullableBool($data['require_uppercase']) : null,
            requireLowercase: array_key_exists('require_lowercase', $data) ? self::nullableBool($data['require_lowercase']) : null,
            requireNumbers: array_key_exists('require_numbers', $data) ? self::nullableBool($data['require_numbers']) : null,
            requireSymbols: array_key_exists('require_symbols', $data) ? self::nullableBool($data['require_symbols']) : null,
            passwordHistoryCount: self::nullableInt($data['password_history_count'] ?? null),
            minAgeDays: self::nullableInt($data['min_age_days'] ?? null),
            maxAgeDays: self::nullableInt($data['max_age_days'] ?? null),
            lockoutAttempts: self::nullableInt($data['lockout_attempts'] ?? null),
            lockoutDurationMinutes: self::nullableInt($data['lockout_duration_minutes'] ?? null),
            status: self::nullableString($data['status'] ?? null),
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

    private static function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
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
