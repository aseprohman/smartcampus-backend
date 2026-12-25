<?php

namespace App\Core\Infrastructure\Payment\Midtrans;

use App\Core\Application\Payment\CreatePaymentChargeRequest;
use App\Core\Application\Payment\PaymentVendorCredentials;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;

class PaymentVAMidtransService extends AbstractMidtransPaymentChannelService
{
    public const SERVICE_KEY = 'virtual_account';

    public const LEGACY_SERVICE_KEY = 'va_bca';

    /** @var array<string, string> */
    private const BANK_CODE_BY_VENDOR = [
        'BCA' => 'bca',
        'BNI' => 'bni',
        'BRI' => 'bri',
        'BSI' => 'bsi',
        'CIMB' => 'cimb',
        'DANAMON' => 'danamon',
        'PERMATA' => 'permata',
        'SAQU' => 'saqu',
        'SEA' => 'seabank',
        'SEABANK' => 'seabank',
    ];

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
        $vendorCode = strtoupper(trim((string) ($channel->paymentVendor?->vendor_code ?? '')));
        $fallbackBank = self::BANK_CODE_BY_VENDOR[$vendorCode] ?? strtolower($vendorCode);
        $bank = strtolower(trim((string) data_get($info, 'midtrans.bank', $fallbackBank)));

        $payload = $this->withSharedPayload([
            'payment_type' => (string) data_get($info, 'midtrans.payment_type', 'bank_transfer'),
            'bank_transfer' => array_filter([
                'bank' => $bank,
                'va_number' => data_get($info, 'midtrans.va_number'),
                'sub_company_code' => data_get($info, 'midtrans.sub_company_code'),
            ], static fn (mixed $value): bool => $value !== null && $value !== ''),
        ], $request);

        if (is_array($request->metadata) && $request->metadata !== []) {
            $payload['metadata'] = $request->metadata;
        }

        return $payload;
    }
}
