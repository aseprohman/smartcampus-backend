<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class VerifyMfaData
{
    public function __construct(
        public string $challengeToken,
        public string $code,
        public string $password = '',
        public bool $rememberMe = false,
        public ?string $clientId = null,
        public ?string $deviceName = null,
        public ?string $guard = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            challengeToken: self::normalizeString($data['challenge_token'] ?? $data['challengeToken'] ?? ''),
            code: self::normalizeString($data['code'] ?? ''),
            password: (string) ($data['password'] ?? ''),
            rememberMe: self::toBoolean($data['remember_me'] ?? $data['rememberMe'] ?? false),
            clientId: self::normalizeNullableString($data['client_id'] ?? $data['clientId'] ?? null),
            deviceName: self::normalizeNullableString($data['device_name'] ?? $data['deviceName'] ?? null),
            guard: self::normalizeNullableString($data['guard'] ?? null),
        );
    }

    public function toArray(): array
    {
        return [
            'challenge_token' => $this->challengeToken,
            'code' => $this->code,
            'password' => $this->password,
            'remember_me' => $this->rememberMe,
            'client_id' => $this->clientId,
            'device_name' => $this->deviceName,
            'guard' => $this->guard,
        ];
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

    private static function toBoolean(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? false;
    }
}
