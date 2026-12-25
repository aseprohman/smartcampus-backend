<?php

namespace App\Core\Application\Payment;

final readonly class CreatePaymentChargeRequest
{
    /**
     * @param  array<string, mixed>|null  $customerDetails
     * @param  array<int, array<string, mixed>>|null  $itemDetails
     * @param  array<string, mixed>|null  $customFields
     * @param  array<string, mixed>|null  $metadata
     */
    public function __construct(
        public string $orderId,
        public int $grossAmount,
        public int $paymentChannelId,
        public ?array $customerDetails = null,
        public ?array $itemDetails = null,
        public ?array $customFields = null,
        public ?string $callbackUrl = null,
        public ?string $finishRedirectUrl = null,
        public ?array $metadata = null,
        public bool $amountIncludesServiceFee = true,
        public ?string $paymentInformation = null,
    ) {}
}
