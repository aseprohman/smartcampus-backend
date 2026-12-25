<?php

namespace App\Core\Application\Payment;

final readonly class PaymentServiceFee
{
    public function __construct(
        public int $inputAmount,
        public int $serviceFeeAmount,
        public int $chargedAmount,
        public bool $amountIncludesServiceFee,
        public string $policy,
    ) {}
}
