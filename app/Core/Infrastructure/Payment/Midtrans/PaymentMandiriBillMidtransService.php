<?php

namespace App\Core\Infrastructure\Payment\Midtrans;

use App\Core\Application\Payment\CreatePaymentChargeRequest;
use App\Core\Application\Payment\PaymentVendorCredentials;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;

final class PaymentMandiriBillMidtransService extends AbstractMidtransPaymentChannelService
{
    public const SERVICE_KEY = 'mandiri_bill';

    public const LEGACY_SERVICE_KEY = 'va_mandiri';

    public static function serviceKey(): string
    {
        return self::SERVICE_KEY;
    }

    public static function serviceKeys(): array
    {
        return [self::SERVICE_KEY, self::LEGACY_SERVICE_KEY];
    }

    protected function buildChargePayload(
        CreatePaymentChargeRequest $request,
        MPaymentChannel $channel,
        PaymentVendorCredentials $credentials,
    ): array {
        $info = is_array($channel->info) ? $channel->info : [];
        $paymentInformation = $this->paymentInformation($request);

        $payload = $this->withSharedPayload([
            'payment_type' => 'echannel',
            'echannel' => array_filter([
                'bill_info1' => $this->limitText((string) data_get($info, 'midtrans.bill_info1', 'Payment:'), 10),
                'bill_info2' => $this->limitText(
                    $paymentInformation ?? (string) data_get($info, 'midtrans.bill_info2', 'Campus bill'),
                    30,
                ),
                'bill_key' => data_get($info, 'midtrans.bill_key'),
            ], static fn (mixed $value): bool => $value !== null && $value !== ''),
        ], $request);

        if (is_array($request->metadata) && $request->metadata !== []) {
            $payload['metadata'] = $request->metadata;
        }

        return $payload;
    }
}
