<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class LoginData
{
    public function __construct(
        public string $identifier,
        public string $identifierType = 'username',
        public string $password = '',
        public bool $rememberMe = false,
        public ?string $clientId = null,
        public ?string $deviceName = null,
        public ?string $guard = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $identifierType = self::resolveIdentifierType($data);
        $identifier = trim((string) ($data['identifier'] ?? ''));
        $identifier = strtolower($identifier);

        return new self(
            identifier: $identifier,
            identifierType: $identifierType !== '' ? $identifierType : 'username',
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
            'identifier' => $this->identifier,
            'identifier_type' => $this->identifierType,
            'password' => $this->password,
            'remember_me' => $this->rememberMe,
            'client_id' => $this->clientId,
            'device_name' => $this->deviceName,
            'guard' => $this->guard,
        ];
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

    private static function resolveIdentifierType(array $data): string
    {
        $rawIdentifierType = $data['identifier_type'] ?? $data['identifierType'] ?? null;

        if ($rawIdentifierType !== null) {
            $identifierType = strtolower(trim((string) $rawIdentifierType));

            return $identifierType !== '' ? $identifierType : 'username';
        }

        $identifier = trim((string) ($data['identifier'] ?? ''));

        if ($identifier !== '' && filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false) {
            return 'email';
        }

        return 'username';
    }
}
