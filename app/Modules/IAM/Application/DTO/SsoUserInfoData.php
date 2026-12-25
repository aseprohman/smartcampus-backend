<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class SsoUserInfoData
{
    public function __construct(
        public string $subject,
        public ?string $email = null,
        public bool $emailVerified = false,
        public ?string $name = null,
        public ?string $preferredUsername = null,
        public ?string $givenName = null,
        public ?string $familyName = null,
        public array $raw = [],
    ) {}

    public static function fromArray(array $payload): self
    {
        return new self(
            subject: self::normalizeString($payload['sub'] ?? $payload['subject'] ?? ''),
            email: self::normalizeNullableEmail($payload['email'] ?? null),
            emailVerified: self::toBoolean($payload['email_verified'] ?? false),
            name: self::normalizeNullableString($payload['name'] ?? null),
            preferredUsername: self::normalizeNullableString($payload['preferred_username'] ?? null),
            givenName: self::normalizeNullableString($payload['given_name'] ?? null),
            familyName: self::normalizeNullableString($payload['family_name'] ?? null),
            raw: $payload,
        );
    }

    public function displayName(): ?string
    {
        return $this->name
            ?? trim(implode(' ', array_filter([$this->givenName, $this->familyName])))
            ?: $this->preferredUsername
            ?: $this->email;
    }

    private static function normalizeString(mixed $value): string
    {
        return trim((string) $value);
    }

    private static function normalizeNullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }

    private static function normalizeNullableEmail(mixed $value): ?string
    {
        $normalized = self::normalizeNullableString($value);

        return $normalized === null ? null : strtolower($normalized);
    }

    private static function toBoolean(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? false;
    }
}
