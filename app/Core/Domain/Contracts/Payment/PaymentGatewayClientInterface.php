<?php

namespace App\Core\Domain\Contracts\Payment;

use App\Core\Application\Payment\PaymentVendorCredentials;

interface PaymentGatewayClientInterface
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function charge(PaymentVendorCredentials $credentials, array $payload): array;

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function checkout(PaymentVendorCredentials $credentials, array $payload): array;

    /** @return array<string, mixed> */
    public function preferences(PaymentVendorCredentials $credentials): array;

    /**
     * @return array<string, mixed>
     */
    public function status(PaymentVendorCredentials $credentials, string $orderId): array;
}
