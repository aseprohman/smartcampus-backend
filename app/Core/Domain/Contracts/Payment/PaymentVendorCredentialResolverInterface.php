<?php

namespace App\Core\Domain\Contracts\Payment;

use App\Core\Application\Payment\PaymentVendorCredentials;

interface PaymentVendorCredentialResolverInterface
{
    public function resolveForVendor(string $vendorCode): PaymentVendorCredentials;
}
