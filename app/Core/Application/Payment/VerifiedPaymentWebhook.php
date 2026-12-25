<?php

namespace App\Core\Application\Payment;

final readonly class VerifiedPaymentWebhook
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public bool $isValid,
        public string $orderId,
        public ?string $transactionId,
        public ?string $paymentType,
        public ?string $externalStatus,
        public string $normalizedStatus,
        public ?string $signatureKey,
        public array $raw = [],
    ) {}
}
