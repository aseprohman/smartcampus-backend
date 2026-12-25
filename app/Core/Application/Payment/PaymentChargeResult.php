<?php

namespace App\Core\Application\Payment;

final readonly class PaymentChargeResult
{
    /**
     * @param  array<string, mixed>|null  $virtualAccount
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $orderId,
        public ?string $transactionId,
        public ?string $externalStatus,
        public string $normalizedStatus,
        public ?string $paymentType,
        public ?string $expiresAt,
        public ?array $virtualAccount,
        public ?string $paymentCode,
        public ?string $qrCodeUrl,
        public ?string $deeplinkUrl,
        public ?string $statusUrl,
        public ?string $cancelUrl,
        public array $raw = [],
    ) {}
}
