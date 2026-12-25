<?php

namespace Tests\Unit\Payment;

use App\Core\Application\Payment\CreatePaymentChargeRequest;
use App\Core\Application\Payment\PaymentVendorCredentials;
use App\Core\Domain\Contracts\Payment\PaymentGatewayClientInterface;
use App\Core\Domain\Contracts\Payment\PaymentVendorCredentialResolverInterface;
use App\Core\Infrastructure\Payment\Midtrans\MidtransPaymentPayloadNormalizer;
use App\Core\Infrastructure\Payment\Midtrans\PaymentVAMidtransService;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MMetodePembayaran;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentVendor;
use Tests\Support\CorePaymentDatabase;
use Tests\TestCase;

final class PaymentVABCAServiceTest extends TestCase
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

    public function test_it_maps_generic_bni_va_charge_payload_and_normalizes_virtual_account(): void
    {
        $vendor = MPaymentVendor::query()->create([
            'vendor' => 'BNI',
            'vendor_code' => 'BNI',
            'is_active' => true,
        ]);

        $method = MMetodePembayaran::query()->create([
            'metode_bayar' => 'Transfer',
            'is_active' => true,
            'is_auto_confirm' => true,
        ]);

        $channel = MPaymentChannel::query()->create([
            'id_metode_pembayaran' => $method->id,
            'id_payment_vendor' => $vendor->id,
            'info' => [
                'gateway' => 'midtrans',
                'service_key' => 'virtual_account',
                'midtrans' => [
                    'payment_type' => 'bank_transfer',
                    'va_number' => '1234567890',
                    'sub_company_code' => '00000',
                ],
            ],
            'is_active' => true,
        ]);

        $capture = new \stdClass;
        $capture->payload = [];
        $capture->credentials = null;

        $service = new PaymentVAMidtransService(
            new class($capture) implements PaymentGatewayClientInterface
            {
                public function __construct(private object $capture) {}

                public function charge(PaymentVendorCredentials $credentials, array $payload): array
                {
                    $this->capture->credentials = $credentials;
                    $this->capture->payload = $payload;

                    return [
                        'order_id' => 'ORDER-VA-1',
                        'transaction_id' => 'trx-va-1',
                        'transaction_status' => 'pending',
                        'payment_type' => 'bank_transfer',
                        'expiry_time' => '2026-07-05 10:00:00',
                        'va_numbers' => [
                            [
                                'bank' => 'bca',
                                'va_number' => '1234567890',
                            ],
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
                    return new PaymentVendorCredentials(vendorCode: $vendorCode, serverKey: 'server-global');
                }
            },
            new MidtransPaymentPayloadNormalizer,
        );

        $result = $service->charge(new CreatePaymentChargeRequest(
            orderId: 'ORDER-VA-1',
            grossAmount: 1500000,
            paymentChannelId: $channel->id,
            customerDetails: [
                'first_name' => 'Budi',
            ],
            itemDetails: [
                [
                    'id' => 'SPP-1',
                    'price' => 1500000,
                    'quantity' => 1,
                    'name' => 'SPP',
                ],
            ],
            customFields: [
                'custom_field1' => 'mahasiswa:1001',
            ],
            metadata: [
                'source' => 'unit-test',
            ],
        ));

        self::assertSame('server-global', $capture->credentials->serverKey);
        self::assertSame('BNI', $capture->credentials->vendorCode);
        self::assertSame('bank_transfer', $capture->payload['payment_type']);
        self::assertSame('ORDER-VA-1', $capture->payload['transaction_details']['order_id']);
        self::assertSame(1500000, $capture->payload['transaction_details']['gross_amount']);
        self::assertSame('bni', $capture->payload['bank_transfer']['bank']);
        self::assertSame('1234567890', $capture->payload['bank_transfer']['va_number']);
        self::assertSame('00000', $capture->payload['bank_transfer']['sub_company_code']);
        self::assertSame('mahasiswa:1001', $capture->payload['custom_field1']);
        self::assertSame(['source' => 'unit-test'], $capture->payload['metadata']);
        self::assertSame('1234567890', $result->virtualAccount['va_number']);
        self::assertSame('pending', $result->normalizedStatus);
    }
}
