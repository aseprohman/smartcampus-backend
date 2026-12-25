<?php

namespace App\Core\Infrastructure\Payment\Midtrans;

use App\Core\Application\Payment\CreatePaymentChargeRequest;
use App\Core\Application\Payment\PaymentVendorCredentials;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;

class PaymentQRISMidtransService extends AbstractMidtransPaymentChannelService
{
    public const SERVICE_KEY = 'qris';

    public const LEGACY_SERVICE_KEY = 'qris_bca';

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
        $payload = $this->withSharedPayload([
            'payment_type' => 'qris',
            'qris' => [
                'acquirer' => (string) data_get($info, 'midtrans.acquirer', 'gopay'),
            ],
        ], $request);

        if (is_array($request->metadata) && $request->metadata !== []) {
            $payload['metadata'] = $request->metadata;
        }

        return $payload;
    }
}
