<?php

namespace Tests\Unit\Payment;

use App\Core\Application\Payment\CreatePaymentChargeRequest;
use App\Core\Application\Payment\PaymentVendorCredentials;
use App\Core\Domain\Contracts\Payment\PaymentGatewayClientInterface;
use App\Core\Domain\Contracts\Payment\PaymentVendorCredentialResolverInterface;
use App\Core\Infrastructure\Payment\Midtrans\MidtransPaymentPayloadNormalizer;
use App\Core\Infrastructure\Payment\Midtrans\PaymentGoPayMidtransService;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MMetodePembayaran;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentVendor;
use Tests\Support\CorePaymentDatabase;
use Tests\TestCase;

final class PaymentGoPayMidtransServiceTest extends TestCase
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

    public function test_it_builds_gopay_charge_and_returns_deeplink(): void
    {
        [$channel, $capture, $service] = $this->fixture();
        $result = $service->charge(new CreatePaymentChargeRequest(
            orderId: 'ORDER-GOPAY-1',
            grossAmount: 10000,
            paymentChannelId: $channel->id,
            finishRedirectUrl: 'https://kampus.example.test/finish',
        ));

        self::assertSame('gopay', $capture->payload['payment_type']);
        self::assertTrue($capture->payload['gopay']['enable_callback']);
        self::assertSame('https://kampus.example.test/finish', $capture->payload['gopay']['callback_url']);
        self::assertSame('https://midtrans.test/gopay', $result->deeplinkUrl);
    }

    private function fixture(): array
    {
        $vendor = MPaymentVendor::query()->create(['vendor' => 'GoPay', 'vendor_code' => 'GOPAY', 'is_active' => true]);
        $method = MMetodePembayaran::query()->create(['metode_bayar' => 'E-Wallet', 'is_active' => true, 'is_auto_confirm' => true]);
        $channel = MPaymentChannel::query()->create([
            'id_metode_pembayaran' => $method->id,
            'id_payment_vendor' => $vendor->id,
            'info' => ['gateway' => 'midtrans', 'service_key' => 'gopay'],
            'is_active' => true,
        ]);
        $capture = new \stdClass;
        $capture->payload = [];
        $service = new PaymentGoPayMidtransService(
            new class($capture) implements PaymentGatewayClientInterface
            {
                public function __construct(private object $capture) {}

                public function charge(PaymentVendorCredentials $credentials, array $payload): array
                {
                    $this->capture->payload = $payload;

                    return [
                        'order_id' => 'ORDER-GOPAY-1',
                        'transaction_status' => 'pending',
                        'payment_type' => 'gopay',
                        'actions' => [['name' => 'deeplink-redirect', 'url' => 'https://midtrans.test/gopay']],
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
                    return new PaymentVendorCredentials(vendorCode: $vendorCode, serverKey: 'server-key');
                }
            },
            new MidtransPaymentPayloadNormalizer,
        );

        return [$channel, $capture, $service];
    }
}
