<?php

namespace App\Core\Application\Payment;

final readonly class PaymentStatusResult
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public string $orderId,
        public ?string $transactionId,
        public ?string $externalStatus,
        public string $normalizedStatus,
        public ?string $paymentType,
        public array $raw = [],
    ) {}
}
