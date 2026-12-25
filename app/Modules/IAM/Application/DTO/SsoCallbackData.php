<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class SsoCallbackData
{
    public function __construct(
        public string $state,
        public ?string $code = null,
        public ?string $error = null,
        public ?string $errorDescription = null,
        public ?string $clientId = null,
        public ?string $deviceName = null,
        public ?string $platform = null,
        public ?string $returnUrl = null,
        public ?string $guard = null,
        public bool $rememberMe = false,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            state: self::normalizeString($data['state'] ?? ''),
            code: self::normalizeNullableString($data['code'] ?? null),
            error: self::normalizeNullableString($data['error'] ?? null),
            errorDescription: self::normalizeNullableString($data['error_description'] ?? null),
            clientId: self::normalizeNullableString($data['client_id'] ?? null),
            deviceName: self::normalizeNullableString($data['device_name'] ?? null),
            platform: self::normalizeNullableString($data['platform'] ?? null),
            returnUrl: self::normalizeNullableString($data['return_url'] ?? null),
            guard: self::normalizeNullableString($data['guard'] ?? null),
            rememberMe: filter_var($data['remember_me'] ?? false, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? false,
        );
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
}
