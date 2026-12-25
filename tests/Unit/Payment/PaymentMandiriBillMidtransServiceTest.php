<?php

namespace Tests\Unit\Payment;

use App\Core\Application\Payment\CreatePaymentChargeRequest;
use App\Core\Application\Payment\PaymentVendorCredentials;
use App\Core\Domain\Contracts\Payment\PaymentGatewayClientInterface;
use App\Core\Domain\Contracts\Payment\PaymentVendorCredentialResolverInterface;
use App\Core\Infrastructure\Payment\Midtrans\MidtransPaymentPayloadNormalizer;
use App\Core\Infrastructure\Payment\Midtrans\PaymentMandiriBillMidtransService;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MMetodePembayaran;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentVendor;
use Tests\Support\CorePaymentDatabase;
use Tests\TestCase;

final class PaymentMandiriBillMidtransServiceTest extends TestCase
{
    use CorePaymentDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpCorePaymentDatabase();
    }

    protected function tearDown(): void
    {
        $this->tearDownCorePaymentDatabase();
        parent::tearDown();
    }

    public function test_it_builds_mandiri_echannel_payload_and_normalizes_bill_key(): void
    {
        $vendor = MPaymentVendor::query()->create([
            'vendor' => 'Bank Mandiri',
            'vendor_code' => 'MANDIRI',
            'is_active' => true,
        ]);
        $method = MMetodePembayaran::query()->create([
            'metode_bayar' => 'Virtual Account',
            'is_active' => true,
            'is_auto_confirm' => true,
        ]);
        $channel = MPaymentChannel::query()->create([
            'id_metode_pembayaran' => $method->id,
            'id_payment_vendor' => $vendor->id,
            'info' => [
                'gateway' => 'midtrans',
                'service_key' => 'mandiri_bill',
                'midtrans' => [
                    'bill_info1' => 'Tagihan:',
                    'bill_info2' => 'Kampus',
                ],
            ],
            'is_active' => true,
        ]);

        $capture = new \stdClass;
        $capture->payload = [];
        $service = new PaymentMandiriBillMidtransService(
            new class($capture) implements PaymentGatewayClientInterface
            {
                public function __construct(private object $capture) {}

                public function charge(PaymentVendorCredentials $credentials, array $payload): array
                {
                    $this->capture->payload = $payload;

                    return [
                        'order_id' => 'ORDER-MANDIRI-1',
                        'transaction_id' => 'trx-mandiri-1',
                        'transaction_status' => 'pending',
                        'payment_type' => 'echannel',
                        'bill_key' => '778347787706',
                        'biller_code' => '70012',
                    ];
                }

                public function checkout(PaymentVendorCredentials $credentials, array $payload): array
                {
                    return [];
                }

                public function preferences(PaymentVendorCredentials $credentials): array
                {
                    return [];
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
                    return new PaymentVendorCredentials(vendorCode: $vendorCode, serverKey: 'server-global');
                }
            },
            new MidtransPaymentPayloadNormalizer,
        );

        $result = $service->charge(new CreatePaymentChargeRequest(
            orderId: 'ORDER-MANDIRI-1',
            grossAmount: 10000,
            paymentChannelId: $channel->id,
            paymentInformation: 'Siti Aminah · NIM 20260001',
        ));

        self::assertSame('echannel', $capture->payload['payment_type']);
        self::assertSame('Tagihan:', $capture->payload['echannel']['bill_info1']);
        self::assertSame('Siti Aminah · NIM 20260001', $capture->payload['echannel']['bill_info2']);
        self::assertSame('mandiri', $result->virtualAccount['bank']);
        self::assertSame('778347787706', $result->virtualAccount['bill_key']);
        self::assertSame('70012', $result->virtualAccount['biller_code']);
        self::assertArrayNotHasKey('va_number', $result->virtualAccount);
    }
}
