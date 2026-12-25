<?php

namespace Tests\Unit\Payment;

use App\Core\Application\Payment\CreatePaymentChargeRequest;
use App\Core\Application\Payment\PaymentVendorCredentials;
use App\Core\Domain\Contracts\Payment\PaymentGatewayClientInterface;
use App\Core\Domain\Contracts\Payment\PaymentVendorCredentialResolverInterface;
use App\Core\Infrastructure\Payment\Midtrans\MidtransPaymentPayloadNormalizer;
use App\Core\Infrastructure\Payment\Midtrans\PaymentQRISBCAService;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MMetodePembayaran;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentVendor;
use Tests\Support\CorePaymentDatabase;
use Tests\TestCase;

final class PaymentQRISBCAServiceTest extends TestCase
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

    public function test_it_maps_qris_alias_payload_and_normalizes_action_urls(): void
    {
        $vendor = MPaymentVendor::query()->create([
            'vendor' => 'BCA',
            'vendor_code' => 'BCA',
            'is_active' => true,
        ]);

        $method = MMetodePembayaran::query()->create([
            'metode_bayar' => 'QRIS',
            'is_active' => true,
            'is_auto_confirm' => true,
        ]);

        $channel = MPaymentChannel::query()->create([
            'id_metode_pembayaran' => $method->id,
            'id_payment_vendor' => $vendor->id,
            'info' => [
                'gateway' => 'midtrans',
                'service_key' => 'qris_bca',
                'midtrans' => [
                    'acquirer' => 'gopay',
                ],
            ],
            'is_active' => true,
        ]);

        $capture = new \stdClass;
        $capture->payload = [];

        $service = new PaymentQRISBCAService(
            new class($capture) implements PaymentGatewayClientInterface
            {
                public function __construct(private object $capture) {}

                public function charge(PaymentVendorCredentials $credentials, array $payload): array
                {
                    $this->capture->payload = $payload;

                    return [
                        'order_id' => 'ORDER-QRIS-1',
                        'transaction_id' => 'trx-qris-1',
                        'transaction_status' => 'pending',
                        'payment_type' => 'qris',
                        'actions' => [
                            ['name' => 'generate-qr-code', 'url' => 'https://midtrans.test/qr'],
                            ['name' => 'deeplink-redirect', 'url' => 'gojek://pay'],
                            ['name' => 'get-status', 'url' => 'https://midtrans.test/status'],
                            ['name' => 'cancel', 'url' => 'https://midtrans.test/cancel'],
                        ],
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
                    return new PaymentVendorCredentials(vendorCode: 'BCA', serverKey: 'server-bca');
                }
            },
            new MidtransPaymentPayloadNormalizer,
        );

        $result = $service->charge(new CreatePaymentChargeRequest(
            orderId: 'ORDER-QRIS-1',
            grossAmount: 250000,
            paymentChannelId: $channel->id,
            itemDetails: [[
                'id' => 'UKT',
                'price' => 250000,
                'quantity' => 1,
                'name' => 'UKT',
            ]],
            finishRedirectUrl: 'https://kampus.example.test/finish',
            amountIncludesServiceFee: false,
            paymentInformation: 'Siti Aminah · NIM 20260001',
        ));

        self::assertSame('qris', $capture->payload['payment_type']);
        self::assertSame('gopay', $capture->payload['qris']['acquirer']);
        self::assertSame(251943, $capture->payload['transaction_details']['gross_amount']);
        self::assertSame('SERVICE-FEE', $capture->payload['item_details'][1]['id']);
        self::assertSame(1943, $capture->payload['item_details'][1]['price']);
        self::assertSame('Siti Aminah · NIM 20260001', $capture->payload['custom_field1']);
        self::assertSame('https://midtrans.test/qr', $result->qrCodeUrl);
        self::assertSame('gojek://pay', $result->deeplinkUrl);
        self::assertSame('https://midtrans.test/status', $result->statusUrl);
        self::assertSame('https://midtrans.test/cancel', $result->cancelUrl);
        self::assertSame('pending', $result->normalizedStatus);
    }
}
