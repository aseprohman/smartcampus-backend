<?php

namespace App\Core\Infrastructure\Payment\Midtrans;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Application\Payment\CreatePaymentChargeRequest;
use App\Core\Application\Payment\PaymentChargeResult;
use App\Core\Application\Payment\PaymentVendorCredentials;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;

final class PaymentSnapVAMidtransService extends AbstractMidtransPaymentChannelService
{
    public const SERVICE_KEY = 'snap_virtual_account';

    public static function serviceKey(): string
    {
        return self::SERVICE_KEY;
    }

    public static function serviceKeys(): array
    {
        return [self::SERVICE_KEY];
    }

    public function charge(CreatePaymentChargeRequest $request): PaymentChargeResult
    {
        $channel = $this->resolveChannel($request->paymentChannelId);
        $credentials = $this->credentialResolver->resolveForVendor($this->vendorCode($channel));
        $raw = $this->gatewayClient->checkout(
            $credentials,
            $this->buildChargePayload($request, $channel, $credentials),
        );

        return new PaymentChargeResult(
            orderId: $request->orderId,
            transactionId: null,
            externalStatus: 'pending',
            normalizedStatus: 'pending',
            paymentType: 'snap',
            expiresAt: null,
            virtualAccount: null,
            paymentCode: null,
            qrCodeUrl: null,
            deeplinkUrl: $this->nullableString($raw['redirect_url'] ?? null),
            statusUrl: null,
            cancelUrl: null,
            raw: $raw,
        );
    }

    protected function buildChargePayload(
        CreatePaymentChargeRequest $request,
        MPaymentChannel $channel,
        PaymentVendorCredentials $credentials,
    ): array {
        $info = is_array($channel->info) ? $channel->info : [];
        $paymentCode = strtolower(trim((string) data_get($info, 'midtrans.enabled_payment')));
        if ($paymentCode === '') {
            throw new ApiException(
                'Selected Snap virtual account channel does not define a Midtrans payment code.',
                422,
                ErrorCode::VALIDATION_ERROR->value,
            );
        }

        $payload = $this->withSharedPayload([
            'enabled_payments' => [$paymentCode],
        ], $request);

        $customVaNumber = data_get($info, 'midtrans.va_number');
        if ($customVaNumber !== null && $customVaNumber !== '') {
            $payload[$paymentCode] = ['va_number' => $customVaNumber];
        }

        if ($request->finishRedirectUrl !== null && trim($request->finishRedirectUrl) !== '') {
            $payload['callbacks'] = ['finish' => trim($request->finishRedirectUrl)];
        }

        return $payload;
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $normalized = trim((string) $value);

        return $normalized !== '' ? $normalized : null;
    }
}
