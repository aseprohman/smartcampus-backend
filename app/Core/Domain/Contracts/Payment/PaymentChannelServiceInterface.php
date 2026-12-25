<?php

namespace App\Core\Domain\Contracts\Payment;

use App\Core\Application\Payment\CreatePaymentChargeRequest;
use App\Core\Application\Payment\PaymentChargeResult;
use App\Core\Application\Payment\PaymentStatusResult;

interface PaymentChannelServiceInterface
{
    public function charge(CreatePaymentChargeRequest $request): PaymentChargeResult;

    public function status(string $orderId, int $paymentChannelId): PaymentStatusResult;
}
