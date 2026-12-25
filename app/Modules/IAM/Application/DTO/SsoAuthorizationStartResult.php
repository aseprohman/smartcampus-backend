<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class SsoAuthorizationStartResult
{
    public function __construct(
        public string $providerCode,
        public string $authorizationUrl,
        public string $state,
        public int $stateExpiresIn,
        public string $correlationId,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            providerCode: self::normalizeString($data['provider_code'] ?? ''),
            authorizationUrl: self::normalizeString($data['authorization_url'] ?? ''),
            state: self::normalizeString($data['state'] ?? ''),
            stateExpiresIn: (int) ($data['state_expires_in'] ?? 0),
            correlationId: self::normalizeString($data['correlation_id'] ?? ''),
        );
    }

    public function toResponseArray(): array
    {
        return [
            'provider' => [
                'code' => $this->providerCode,
            ],
            'authorization_url' => $this->authorizationUrl,
            'state' => $this->state,
            'state_expires_in' => $this->stateExpiresIn,
            'correlation_id' => $this->correlationId,
        ];
    }

    private static function normalizeString(mixed $value): string
    {
        return trim((string) $value);
    }
}
