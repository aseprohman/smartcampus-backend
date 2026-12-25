<?php

namespace Tests\Unit\Payment;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Infrastructure\Payment\Midtrans\EnvMidtransVendorCredentialResolver;
use Tests\Support\UsesTemporarySystemConfigParams;
use Tests\TestCase;

final class EnvMidtransVendorCredentialResolverTest extends TestCase
{
    use UsesTemporarySystemConfigParams;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTemporarySystemConfigParams();
    }

    protected function tearDown(): void
    {
        $this->tearDownTemporarySystemConfigParams();
        parent::tearDown();
    }

    public function test_it_resolves_midtrans_credentials_by_vendor_code(): void
    {
        config()->set('payment.midtrans.vendors.BCA', [
            'server_key' => 'server-bca',
            'client_key' => 'client-bca',
            'merchant_id' => 'merchant-bca',
            'is_production' => true,
            'is_3ds' => false,
        ]);

        $credentials = (new EnvMidtransVendorCredentialResolver)->resolveForVendor('bca');

        self::assertSame('BCA', $credentials->vendorCode);
        self::assertSame('server-bca', $credentials->serverKey);
        self::assertSame('client-bca', $credentials->clientKey);
        self::assertSame('merchant-bca', $credentials->merchantId);
        self::assertTrue($credentials->isProduction);
        self::assertFalse($credentials->is3ds);
    }

    public function test_it_throws_when_server_key_is_missing(): void
    {
        config()->set('payment.midtrans.vendors.BCA', [
            'server_key' => '',
        ]);

        $resolver = new EnvMidtransVendorCredentialResolver;

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Midtrans server key for vendor [BCA] is not configured.');

        $resolver->resolveForVendor('BCA');
    }
}
