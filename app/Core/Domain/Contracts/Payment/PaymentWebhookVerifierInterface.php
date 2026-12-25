<?php

namespace App\Core\Domain\Contracts\Payment;

use App\Core\Application\Payment\VerifiedPaymentWebhook;

interface PaymentWebhookVerifierInterface
{
    /**
     * @param array<string, mixed> $payload
     */
    public function verify(array $payload, string $vendorCode): VerifiedPaymentWebhook;
}
