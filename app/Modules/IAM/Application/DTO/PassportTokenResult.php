<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class PassportTokenResult
{
    public function __construct(
        public string $tokenType,
        public string $accessToken,
        public string $refreshToken,
        public int $expiresIn,
        public array $raw = [],
    ) {}

    public static function fromArray(array $payload): self
    {
        return new self(
            tokenType: (string) ($payload['token_type'] ?? 'Bearer'),
            accessToken: (string) ($payload['access_token'] ?? ''),
            refreshToken: (string) ($payload['refresh_token'] ?? ''),
            expiresIn: (int) ($payload['expires_in'] ?? 0),
            raw: $payload,
        );
    }

    public function toResponseArray(): array
    {
        return [
            'token_type' => $this->tokenType,
            'access_token' => $this->accessToken,
            'refresh_token' => $this->refreshToken,
            'expires_in' => $this->expiresIn,
        ];
    }
}
