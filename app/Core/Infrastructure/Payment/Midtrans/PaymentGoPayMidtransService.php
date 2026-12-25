<?php

namespace App\Core\Infrastructure\Payment\Midtrans;

use App\Core\Application\Payment\CreatePaymentChargeRequest;
use App\Core\Application\Payment\PaymentVendorCredentials;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;

final class PaymentGoPayMidtransService extends AbstractMidtransPaymentChannelService
{
    public const SERVICE_KEY = 'gopay';

    public static function serviceKey(): string
    {
        return self::SERVICE_KEY;
    }

    public static function serviceKeys(): array
    {
        return [self::SERVICE_KEY];
    }

    protected function buildChargePayload(
        CreatePaymentChargeRequest $request,
        MPaymentChannel $channel,
        PaymentVendorCredentials $credentials,
    ): array {
        $info = is_array($channel->info) ? $channel->info : [];
        $callbackUrl = $request->finishRedirectUrl
            ?? $request->callbackUrl
            ?? data_get($info, 'midtrans.callback_url');
        $gopay = [];

        if (is_string($callbackUrl) && trim($callbackUrl) !== '') {
            $gopay = [
                'enable_callback' => true,
                'callback_url' => trim($callbackUrl),
            ];
        }

        return $this->withSharedPayload(array_filter([
            'payment_type' => 'gopay',
            'gopay' => $gopay,
        ], static fn (mixed $value): bool => $value !== []), $request);
    }
}
