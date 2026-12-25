<?php

namespace Tests\Unit\Payment;

use App\Core\Application\Payment\MidtransPaymentAvailabilityService;
use App\Core\Application\Payment\PaymentVendorCredentials;
use App\Core\Domain\Contracts\Payment\PaymentGatewayClientInterface;
use App\Core\Domain\Contracts\Payment\PaymentVendorCredentialResolverInterface;
use Tests\TestCase;

final class MidtransPaymentAvailabilityServiceTest extends TestCase
{
    public function test_it_returns_only_enabled_snap_payment_codes(): void
    {
        $service = new MidtransPaymentAvailabilityService(
            new class implements PaymentGatewayClientInterface
            {
                public function charge(PaymentVendorCredentials $credentials, array $payload): array
                {
                    return [];
                }

                public function checkout(PaymentVendorCredentials $credentials, array $payload): array
                {
                    return [];
                }

                public function preferences(PaymentVendorCredentials $credentials): array
                {
                    return [
                        'payment_channels' => [
                            ['name' => 'bca_va', 'enabled' => true],
                            ['name' => 'danamon_va', 'enabled' => false],
                            ['name' => 'seabank_va', 'enabled' => true],
                        ],
                    ];
                }

                public function status(PaymentVendorCredentials $credentials, string $orderId): array
                {
                    return [];
                }
            },
            new class implements PaymentVendorCredentialResolverInterface
            {
                public function resolveForVendor(string $vendorCode): PaymentVendorCredentials
                {
                    return new PaymentVendorCredentials(vendorCode: $vendorCode, serverKey: 'server-key');
                }
            },
        );

        self::assertSame(['bca_va', 'seabank_va'], $service->enabledPaymentCodes());
    }
}
