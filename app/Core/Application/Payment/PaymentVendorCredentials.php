<?php

namespace App\Core\Application\Payment;

final readonly class PaymentVendorCredentials
{
    public function __construct(
        public string $vendorCode,
        public string $serverKey,
        public ?string $clientKey = null,
        public ?string $merchantId = null,
        public bool $isProduction = false,
        public bool $is3ds = false,
    ) {}
}
