<?php

namespace Tests\Unit\Payment;

use App\Core\Infrastructure\Payment\Midtrans\MidtransPaymentPayloadNormalizer;
use Tests\TestCase;

final class MidtransPaymentPayloadNormalizerTest extends TestCase
{
    public function test_it_normalizes_expected_midtrans_statuses(): void
    {
        $normalizer = new MidtransPaymentPayloadNormalizer();

        $cases = [
            'capture' => 'paid',
            'settlement' => 'paid',
            'pending' => 'pending',
            'deny' => 'failed',
            'cancel' => 'failed',
            'expire' => 'failed',
        ];

        foreach ($cases as $externalStatus => $normalizedStatus) {
            $result = $normalizer->normalizeStatusResult([
                'order_id' => 'ORDER-1',
                'transaction_id' => 'trx-1',
                'transaction_status' => $externalStatus,
                'payment_type' => 'bank_transfer',
            ]);

            self::assertSame($normalizedStatus, $result->normalizedStatus);
        }
    }
}
