<?php

namespace Tests\Unit\Payment;

use App\Core\Infrastructure\Payment\Midtrans\EnvMidtransVendorCredentialResolver;
use App\Core\Infrastructure\Payment\Midtrans\MidtransPaymentPayloadNormalizer;
use App\Core\Infrastructure\Payment\Midtrans\MidtransWebhookVerifier;
use Tests\Support\UsesTemporarySystemConfigParams;
use Tests\TestCase;

final class MidtransWebhookVerifierTest extends TestCase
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

    public function test_it_accepts_valid_midtrans_signature(): void
    {
        config()->set('payment.midtrans.vendors.BCA', [
            'server_key' => 'server-bca',
        ]);

        $payload = [
            'order_id' => 'ORDER-20260705-0001',
            'transaction_id' => 'trx-123',
            'payment_type' => 'bank_transfer',
            'transaction_status' => 'settlement',
            'status_code' => '200',
            'gross_amount' => '1500000.00',
        ];
        $payload['signature_key'] = hash('sha512', 'ORDER-20260705-00012001500000.00server-bca');

        $result = (new MidtransWebhookVerifier(
            new EnvMidtransVendorCredentialResolver,
            new MidtransPaymentPayloadNormalizer,
        ))->verify($payload, 'BCA');

        self::assertTrue($result->isValid);
        self::assertSame('paid', $result->normalizedStatus);
        self::assertSame('settlement', $result->externalStatus);
    }

    public function test_it_rejects_invalid_midtrans_signature(): void
    {
        config()->set('payment.midtrans.vendors.BCA', [
            'server_key' => 'server-bca',
        ]);

        $payload = [
            'order_id' => 'ORDER-20260705-0001',
            'transaction_id' => 'trx-123',
            'payment_type' => 'bank_transfer',
            'transaction_status' => 'pending',
            'status_code' => '200',
            'gross_amount' => '1500000.00',
            'signature_key' => 'invalid-signature',
        ];

        $result = (new MidtransWebhookVerifier(
            new EnvMidtransVendorCredentialResolver,
            new MidtransPaymentPayloadNormalizer,
        ))->verify($payload, 'BCA');

        self::assertFalse($result->isValid);
        self::assertSame('pending', $result->normalizedStatus);
    }
}
