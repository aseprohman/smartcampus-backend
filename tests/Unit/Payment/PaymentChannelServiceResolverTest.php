<?php

namespace Tests\Unit\Payment;

use App\Core\Application\Payment\PaymentChannelServiceResolver;
use App\Core\Application\Payment\PaymentVendorCredentials;
use App\Core\Domain\Contracts\Payment\PaymentGatewayClientInterface;
use App\Core\Domain\Contracts\Payment\PaymentVendorCredentialResolverInterface;
use App\Core\Infrastructure\Payment\Midtrans\MidtransPaymentPayloadNormalizer;
use App\Core\Infrastructure\Payment\Midtrans\PaymentGoPayMidtransService;
use App\Core\Infrastructure\Payment\Midtrans\PaymentMandiriBillMidtransService;
use App\Core\Infrastructure\Payment\Midtrans\PaymentOverTheCounterMidtransService;
use App\Core\Infrastructure\Payment\Midtrans\PaymentQRISMidtransService;
use App\Core\Infrastructure\Payment\Midtrans\PaymentSnapVAMidtransService;
use App\Core\Infrastructure\Payment\Midtrans\PaymentVAMidtransService;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MMetodePembayaran;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentVendor;
use Tests\Support\CorePaymentDatabase;
use Tests\TestCase;

final class PaymentChannelServiceResolverTest extends TestCase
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

    public function test_it_selects_service_from_payment_channel_info_service_key(): void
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

        $vaChannel = MPaymentChannel::query()->create([
            'id_metode_pembayaran' => $method->id,
            'id_payment_vendor' => $vendor->id,
            'info' => [
                'gateway' => 'midtrans',
                'service_key' => 'va_bca',
            ],
            'is_active' => true,
        ]);

        $qrisChannel = MPaymentChannel::query()->create([
            'id_metode_pembayaran' => $method->id,
            'id_payment_vendor' => $vendor->id,
            'info' => [
                'gateway' => 'midtrans',
                'service_key' => 'qris_bca',
            ],
            'is_active' => true,
        ]);

        $resolver = new PaymentChannelServiceResolver(
            new PaymentVAMidtransService($this->fakeGateway(), $this->fakeCredentialResolver(), new MidtransPaymentPayloadNormalizer),
            new PaymentMandiriBillMidtransService($this->fakeGateway(), $this->fakeCredentialResolver(), new MidtransPaymentPayloadNormalizer),
            new PaymentSnapVAMidtransService($this->fakeGateway(), $this->fakeCredentialResolver(), new MidtransPaymentPayloadNormalizer),
            new PaymentQRISMidtransService($this->fakeGateway(), $this->fakeCredentialResolver(), new MidtransPaymentPayloadNormalizer),
            new PaymentGoPayMidtransService($this->fakeGateway(), $this->fakeCredentialResolver(), new MidtransPaymentPayloadNormalizer),
            new PaymentOverTheCounterMidtransService($this->fakeGateway(), $this->fakeCredentialResolver(), new MidtransPaymentPayloadNormalizer),
        );

        self::assertInstanceOf(PaymentVAMidtransService::class, $resolver->forChannel($vaChannel));
        self::assertInstanceOf(PaymentQRISMidtransService::class, $resolver->forChannel($qrisChannel));
        self::assertSame('virtual_account', $resolver->describeChannel($vaChannel)['payment_library_key']);
        self::assertTrue($resolver->describeChannel($vaChannel)['is_executable']);
        self::assertSame('qris', $resolver->describeChannel($qrisChannel)['payment_library_key']);
        self::assertSame(
            ['virtual_account', 'mandiri_bill', 'snap_virtual_account', 'qris', 'gopay', 'over_the_counter'],
            array_column($resolver->catalog(), 'key'),
        );
    }

    public function test_it_marks_unlinked_and_unknown_channels_as_not_executable(): void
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
        $unlinked = MPaymentChannel::query()->create([
            'id_metode_pembayaran' => $method->id,
            'id_payment_vendor' => $vendor->id,
            'is_active' => true,
        ]);
        $unknown = MPaymentChannel::query()->create([
            'id_metode_pembayaran' => $method->id,
            'id_payment_vendor' => $vendor->id,
            'info' => ['gateway' => 'midtrans', 'service_key' => 'unknown'],
            'is_active' => true,
        ]);
        $resolver = new PaymentChannelServiceResolver(
            new PaymentVAMidtransService($this->fakeGateway(), $this->fakeCredentialResolver(), new MidtransPaymentPayloadNormalizer),
            new PaymentMandiriBillMidtransService($this->fakeGateway(), $this->fakeCredentialResolver(), new MidtransPaymentPayloadNormalizer),
            new PaymentSnapVAMidtransService($this->fakeGateway(), $this->fakeCredentialResolver(), new MidtransPaymentPayloadNormalizer),
            new PaymentQRISMidtransService($this->fakeGateway(), $this->fakeCredentialResolver(), new MidtransPaymentPayloadNormalizer),
            new PaymentGoPayMidtransService($this->fakeGateway(), $this->fakeCredentialResolver(), new MidtransPaymentPayloadNormalizer),
            new PaymentOverTheCounterMidtransService($this->fakeGateway(), $this->fakeCredentialResolver(), new MidtransPaymentPayloadNormalizer),
        );

        self::assertSame('unlinked', $resolver->describeChannel($unlinked)['link_status']);
        self::assertFalse($resolver->describeChannel($unlinked)['is_executable']);
        self::assertSame('unsupported', $resolver->describeChannel($unknown)['link_status']);
        self::assertFalse($resolver->describeChannel($unknown)['is_executable']);
    }

    private function fakeGateway(): PaymentGatewayClientInterface
    {
        return new class implements PaymentGatewayClientInterface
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
                return [];
            }

            public function status(PaymentVendorCredentials $credentials, string $orderId): array
            {
                return [];
            }
        };
    }

    private function fakeCredentialResolver(): PaymentVendorCredentialResolverInterface
    {
        return new class implements PaymentVendorCredentialResolverInterface
        {
            public function resolveForVendor(string $vendorCode): PaymentVendorCredentials
            {
                return new PaymentVendorCredentials(
                    vendorCode: strtoupper($vendorCode),
                    serverKey: 'server-key',
                );
            }
        };
    }
}
