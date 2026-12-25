<?php

namespace App\Core\Domain\Contracts\Payment;

interface MidtransPaymentAvailabilityInterface
{
    /** @return list<string>|null */
    public function enabledPaymentCodes(): ?array;
}
