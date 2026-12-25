<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class StartSsoLoginData
{
    public function __construct(
        public ?string $redirectUri = null,
        public ?string $clientId = null,
        public ?string $deviceName = null,
        public ?string $platform = null,
        public ?string $returnUrl = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            redirectUri: self::normalizeNullableString($data['redirect_uri'] ?? null),
            clientId: self::normalizeNullableString($data['client_id'] ?? null),
            deviceName: self::normalizeNullableString($data['device_name'] ?? null),
            platform: self::normalizeNullablePlatform($data['platform'] ?? null),
            returnUrl: self::normalizeNullableString($data['return_url'] ?? null),
        );
    }

    public function toArray(): array
    {
        return [
            'redirect_uri' => $this->redirectUri,
            'client_id' => $this->clientId,
            'device_name' => $this->deviceName,
            'platform' => $this->platform,
            'return_url' => $this->returnUrl,
        ];
    }

    private static function normalizeNullablePlatform(mixed $value): ?string
    {
        $value = self::normalizeNullableString($value);

        return $value === null ? null : strtolower($value);
    }

    private static function normalizeNullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
