<?php

namespace App\Core\Infrastructure\Payment\Midtrans;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Application\Payment\PaymentServiceFee;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;

final class MidtransServiceFeeCalculator
{
    private const VAT_NUMERATOR = 111;

    private const VAT_DENOMINATOR = 100;

    public function calculate(
        MPaymentChannel $channel,
        int $amount,
        bool $amountIncludesServiceFee,
    ): PaymentServiceFee {
        $info = is_array($channel->info) ? $channel->info : [];
        $serviceKey = strtolower(trim((string) data_get($info, 'service_key')));

        [$feeAmount, $policy] = match ($serviceKey) {
            'virtual_account', 'va_bca', 'mandiri_bill', 'va_mandiri', 'snap_virtual_account' => [
                $this->withVat(4000),
                'midtrans_bank_transfer_4000_plus_vat_11_percent',
            ],
            'gopay' => [
                $this->percentageWithVat($amount, 2, 100),
                'midtrans_gopay_2_percent_plus_vat_11_percent',
            ],
            'qris', 'qris_bca' => [
                $this->percentageWithVat($amount, 7, 1000),
                'midtrans_qris_0_7_percent_plus_vat_11_percent',
            ],
            'over_the_counter' => [
                5000,
                'midtrans_over_the_counter_5000_tax_included',
            ],
            default => throw new ApiException(
                'Midtrans service fee policy is not available for the selected payment channel.',
                422,
                ErrorCode::VALIDATION_ERROR->value,
            ),
        };

        return new PaymentServiceFee(
            inputAmount: $amount,
            serviceFeeAmount: $feeAmount,
            chargedAmount: $amountIncludesServiceFee ? $amount : $amount + $feeAmount,
            amountIncludesServiceFee: $amountIncludesServiceFee,
            policy: $policy,
        );
    }

    private function withVat(int $feeAmount): int
    {
        return $this->ceilRatio($feeAmount * self::VAT_NUMERATOR, self::VAT_DENOMINATOR);
    }

    private function percentageWithVat(int $amount, int $rateNumerator, int $rateDenominator): int
    {
        return $this->ceilRatio(
            $amount * $rateNumerator * self::VAT_NUMERATOR,
            $rateDenominator * self::VAT_DENOMINATOR,
        );
    }

    private function ceilRatio(int $numerator, int $denominator): int
    {
        return intdiv($numerator + $denominator - 1, $denominator);
    }
}
