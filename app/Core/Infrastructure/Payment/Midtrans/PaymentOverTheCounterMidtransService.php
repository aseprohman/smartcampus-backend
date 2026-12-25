<?php

namespace App\Core\Infrastructure\Payment\Midtrans;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Application\Payment\CreatePaymentChargeRequest;
use App\Core\Application\Payment\PaymentVendorCredentials;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;

final class PaymentOverTheCounterMidtransService extends AbstractMidtransPaymentChannelService
{
    public const SERVICE_KEY = 'over_the_counter';

    private const SUPPORTED_STORES = ['alfamart', 'indomaret'];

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
        $store = strtolower(trim((string) data_get($info, 'midtrans.store')));
        $paymentInformation = $this->paymentInformation($request);

        if (! in_array($store, self::SUPPORTED_STORES, true)) {
            throw new ApiException(
                'Selected over-the-counter payment channel has an unsupported store.',
                422,
                ErrorCode::VALIDATION_ERROR->value,
            );
        }

        $cstore = array_filter([
            'store' => $store,
            'message' => $this->limitText(
                $paymentInformation ?? (string) data_get($info, 'midtrans.message', 'Campus bill'),
                20,
            ),
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        if ($store === 'alfamart') {
            $injectedLines = $paymentInformation === null
                ? []
                : array_values(array_filter([
                    mb_substr($paymentInformation, 0, 40),
                    mb_substr($paymentInformation, 40, 40),
                    mb_substr($paymentInformation, 80, 40),
                ], static fn (string $value): bool => $value !== ''));

            foreach ([1, 2, 3] as $index => $line) {
                $key = "alfamart_free_text_{$line}";
                $value = $injectedLines[$index] ?? data_get($info, "midtrans.{$key}");
                if (is_string($value) && trim($value) !== '') {
                    $cstore[$key] = $this->limitText($value, 40);
                }
            }
        }

        return $this->withSharedPayload([
            'payment_type' => 'cstore',
            'cstore' => $cstore,
        ], $request);
    }
}
