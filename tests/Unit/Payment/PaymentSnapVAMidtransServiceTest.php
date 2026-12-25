<?php

namespace Tests\Unit\Payment;

use App\Core\Application\Payment\CreatePaymentChargeRequest;
use App\Core\Application\Payment\PaymentVendorCredentials;
use App\Core\Domain\Contracts\Payment\PaymentGatewayClientInterface;
use App\Core\Domain\Contracts\Payment\PaymentVendorCredentialResolverInterface;
use App\Core\Infrastructure\Payment\Midtrans\MidtransPaymentPayloadNormalizer;
use App\Core\Infrastructure\Payment\Midtrans\PaymentSnapVAMidtransService;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MMetodePembayaran;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentVendor;
use Tests\Support\CorePaymentDatabase;
use Tests\TestCase;

final class PaymentSnapVAMidtransServiceTest extends TestCase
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

    public function test_it_creates_single_channel_snap_checkout(): void
    {
        $vendor = MPaymentVendor::query()->create([
            'vendor' => 'SeaBank',
            'vendor_code' => 'SEA',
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
                'service_key' => 'snap_virtual_account',
                'midtrans' => ['enabled_payment' => 'seabank_va'],
            ],
            'is_active' => true,
        ]);

        $capture = new \stdClass;
        $capture->payload = [];
        $service = new PaymentSnapVAMidtransService(
            new class($capture) implements PaymentGatewayClientInterface
            {
                public function __construct(private object $capture) {}

                public function charge(PaymentVendorCredentials $credentials, array $payload): array
                {
                    return [];
                }

                public function checkout(PaymentVendorCredentials $credentials, array $payload): array
                {
                    $this->capture->payload = $payload;

                    return [
                        'token' => 'snap-token',
                        'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token',
                    ];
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
            orderId: 'ORDER-SNAP-VA-1',
            grossAmount: 10000,
            paymentChannelId: $channel->id,
        ));

        self::assertSame(['seabank_va'], $capture->payload['enabled_payments']);
        self::assertSame('ORDER-SNAP-VA-1', $capture->payload['transaction_details']['order_id']);
        self::assertSame('snap', $result->paymentType);
        self::assertSame('pending', $result->normalizedStatus);
        self::assertSame(
            'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token',
            $result->deeplinkUrl,
        );
    }
}
