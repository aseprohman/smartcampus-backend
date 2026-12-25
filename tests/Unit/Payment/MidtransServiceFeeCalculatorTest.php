<?php

namespace Tests\Unit\Payment;

use App\Core\Infrastructure\Payment\Midtrans\MidtransServiceFeeCalculator;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MidtransServiceFeeCalculatorTest extends TestCase
{
    #[DataProvider('fixedFeePolicies')]
    public function test_it_calculates_published_fixed_fees(
        string $serviceKey,
        int $expectedFee,
    ): void {
        $fee = (new MidtransServiceFeeCalculator)->calculate(
            $this->channel($serviceKey),
            100000,
            false,
        );

        self::assertSame($expectedFee, $fee->serviceFeeAmount);
        self::assertSame(100000 + $expectedFee, $fee->chargedAmount);
        self::assertFalse($fee->amountIncludesServiceFee);
    }

    #[DataProvider('percentageFeePolicies')]
    public function test_it_calculates_published_percentage_fees(
        string $serviceKey,
        int $expectedFee,
    ): void {
        $fee = (new MidtransServiceFeeCalculator)->calculate(
            $this->channel($serviceKey),
            100000,
            false,
        );

        self::assertSame($expectedFee, $fee->serviceFeeAmount);
        self::assertSame(100000 + $expectedFee, $fee->chargedAmount);
    }

    public function test_it_does_not_add_fee_when_input_amount_already_includes_it(): void
    {
        $fee = (new MidtransServiceFeeCalculator)->calculate(
            $this->channel('virtual_account'),
            100000,
            true,
        );

        self::assertSame(4440, $fee->serviceFeeAmount);
        self::assertSame(100000, $fee->chargedAmount);
        self::assertTrue($fee->amountIncludesServiceFee);
    }

    public static function fixedFeePolicies(): array
    {
        return [
            'virtual account' => ['virtual_account', 4440],
            'mandiri bill' => ['mandiri_bill', 4440],
            'snap virtual account' => ['snap_virtual_account', 4440],
            'over the counter' => ['over_the_counter', 5000],
        ];
    }

    public static function percentageFeePolicies(): array
    {
        return [
            'GoPay' => ['gopay', 2220],
            'QRIS' => ['qris', 777],
        ];
    }

    private function channel(string $serviceKey): MPaymentChannel
    {
        $channel = new MPaymentChannel;
        $channel->info = [
            'gateway' => 'midtrans',
            'service_key' => $serviceKey,
        ];

        return $channel;
    }
}
