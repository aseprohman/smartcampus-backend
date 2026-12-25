<?php

namespace Tests\Unit\Payment;

use App\Core\Application\Payment\CreatePaymentChargeRequest;
use App\Core\Application\Payment\PaymentVendorCredentials;
use App\Core\Domain\Contracts\Payment\PaymentGatewayClientInterface;
use App\Core\Domain\Contracts\Payment\PaymentVendorCredentialResolverInterface;
use App\Core\Infrastructure\Payment\Midtrans\MidtransPaymentPayloadNormalizer;
use App\Core\Infrastructure\Payment\Midtrans\PaymentOverTheCounterMidtransService;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MMetodePembayaran;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentVendor;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CorePaymentDatabase;
use Tests\TestCase;

final class PaymentOverTheCounterMidtransServiceTest extends TestCase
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

    #[DataProvider('stores')]
    public function test_it_builds_cstore_charge_and_normalizes_payment_code(string $store): void
    {
        $vendor = MPaymentVendor::query()->create(['vendor' => ucfirst($store), 'vendor_code' => strtoupper($store), 'is_active' => true]);
        $method = MMetodePembayaran::query()->create(['metode_bayar' => 'Over The Counter', 'is_active' => true, 'is_auto_confirm' => true]);
        $channel = MPaymentChannel::query()->create([
            'id_metode_pembayaran' => $method->id,
            'id_payment_vendor' => $vendor->id,
            'info' => ['gateway' => 'midtrans', 'service_key' => 'over_the_counter', 'midtrans' => ['store' => $store]],
            'is_active' => true,
        ]);
        $capture = new \stdClass;
        $capture->payload = [];
        $service = new PaymentOverTheCounterMidtransService(
            new class($capture) implements PaymentGatewayClientInterface
            {
                public function __construct(private object $capture) {}

                public function charge(PaymentVendorCredentials $credentials, array $payload): array
                {
                    $this->capture->payload = $payload;

                    return ['order_id' => 'ORDER-CSTORE-1', 'transaction_status' => 'pending', 'payment_type' => 'cstore', 'payment_code' => '1234567890'];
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

        $result = $service->charge(new CreatePaymentChargeRequest(
            orderId: 'ORDER-CSTORE-1',
            grossAmount: 10000,
            paymentChannelId: $channel->id,
            paymentInformation: 'Siti Aminah · NIM 20260001 · UKT Semester Ganjil',
        ));

        self::assertSame('cstore', $capture->payload['payment_type']);
        self::assertSame($store, $capture->payload['cstore']['store']);
        self::assertSame('Siti Aminah · NIM 20', $capture->payload['cstore']['message']);
        if ($store === 'alfamart') {
            self::assertSame(
                'Siti Aminah · NIM 20260001 · UKT Semeste',
                $capture->payload['cstore']['alfamart_free_text_1'],
            );
            self::assertSame('r Ganjil', $capture->payload['cstore']['alfamart_free_text_2']);
        }
        self::assertSame('1234567890', $result->paymentCode);
    }

    public static function stores(): array
    {
        return [['alfamart'], ['indomaret']];
    }
}
