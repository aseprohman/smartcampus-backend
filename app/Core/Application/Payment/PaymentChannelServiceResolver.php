<?php

namespace App\Core\Application\Payment;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Domain\Contracts\Payment\PaymentChannelServiceInterface;
use App\Core\Domain\Contracts\Payment\PaymentChannelServiceResolverInterface;
use App\Core\Infrastructure\Payment\Midtrans\PaymentGoPayMidtransService;
use App\Core\Infrastructure\Payment\Midtrans\PaymentMandiriBillMidtransService;
use App\Core\Infrastructure\Payment\Midtrans\PaymentOverTheCounterMidtransService;
use App\Core\Infrastructure\Payment\Midtrans\PaymentQRISMidtransService;
use App\Core\Infrastructure\Payment\Midtrans\PaymentSnapVAMidtransService;
use App\Core\Infrastructure\Payment\Midtrans\PaymentVAMidtransService;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;

final readonly class PaymentChannelServiceResolver implements PaymentChannelServiceResolverInterface
{
    public function __construct(
        private PaymentVAMidtransService $paymentVAService,
        private PaymentMandiriBillMidtransService $paymentMandiriBillService,
        private PaymentSnapVAMidtransService $paymentSnapVAService,
        private PaymentQRISMidtransService $paymentQRISService,
        private PaymentGoPayMidtransService $paymentGoPayService,
        private PaymentOverTheCounterMidtransService $paymentOverTheCounterService,
    ) {}

    public function catalog(): array
    {
        return [
            ['key' => PaymentVAMidtransService::SERVICE_KEY, 'label' => 'Midtrans Virtual Account', 'gateway' => 'midtrans'],
            ['key' => PaymentMandiriBillMidtransService::SERVICE_KEY, 'label' => 'Midtrans Mandiri Bill', 'gateway' => 'midtrans'],
            ['key' => PaymentSnapVAMidtransService::SERVICE_KEY, 'label' => 'Midtrans Snap Virtual Account', 'gateway' => 'midtrans'],
            ['key' => PaymentQRISMidtransService::SERVICE_KEY, 'label' => 'Midtrans QRIS', 'gateway' => 'midtrans'],
            ['key' => PaymentGoPayMidtransService::SERVICE_KEY, 'label' => 'Midtrans GoPay Deeplink', 'gateway' => 'midtrans'],
            ['key' => PaymentOverTheCounterMidtransService::SERVICE_KEY, 'label' => 'Midtrans Over The Counter', 'gateway' => 'midtrans'],
        ];
    }

    public function describeChannel(MPaymentChannel $channel): array
    {
        $info = is_array($channel->info) ? $channel->info : [];
        $gateway = strtolower(trim((string) ($info['gateway'] ?? '')));
        $rawServiceKey = strtolower(trim((string) ($info['service_key'] ?? '')));
        $isLinked = $gateway !== '' || $rawServiceKey !== '';
        $serviceKey = $this->canonicalServiceKey($rawServiceKey);
        $isExecutable = $gateway === 'midtrans' && $serviceKey !== null;

        return [
            'payment_library_key' => $serviceKey,
            'is_linked' => $isLinked,
            'is_executable' => $isExecutable,
            'link_status' => $isExecutable ? 'linked' : ($isLinked ? 'unsupported' : 'unlinked'),
        ];
    }

    public function forChannel(MPaymentChannel $channel): PaymentChannelServiceInterface
    {
        $channel->loadMissing(['paymentVendor', 'metodePembayaran']);

        $info = is_array($channel->info) ? $channel->info : [];
        $gateway = strtolower(trim((string) ($info['gateway'] ?? '')));
        $serviceKey = $this->canonicalServiceKey(strtolower(trim((string) ($info['service_key'] ?? ''))));

        if ($gateway !== 'midtrans') {
            throw new ApiException(
                'Unsupported payment gateway configured for the selected payment channel.',
                422,
                ErrorCode::VALIDATION_ERROR->value
            );
        }

        return match ($serviceKey) {
            PaymentVAMidtransService::SERVICE_KEY => $this->paymentVAService,
            PaymentMandiriBillMidtransService::SERVICE_KEY => $this->paymentMandiriBillService,
            PaymentSnapVAMidtransService::SERVICE_KEY => $this->paymentSnapVAService,
            PaymentQRISMidtransService::SERVICE_KEY => $this->paymentQRISService,
            PaymentGoPayMidtransService::SERVICE_KEY => $this->paymentGoPayService,
            PaymentOverTheCounterMidtransService::SERVICE_KEY => $this->paymentOverTheCounterService,
            default => throw new ApiException(
                'Unsupported payment service key configured for the selected payment channel.',
                422,
                ErrorCode::VALIDATION_ERROR->value
            ),
        };
    }

    private function canonicalServiceKey(string $serviceKey): ?string
    {
        return match ($serviceKey) {
            PaymentVAMidtransService::SERVICE_KEY,
            PaymentVAMidtransService::LEGACY_SERVICE_KEY => PaymentVAMidtransService::SERVICE_KEY,
            PaymentMandiriBillMidtransService::SERVICE_KEY,
            PaymentMandiriBillMidtransService::LEGACY_SERVICE_KEY => PaymentMandiriBillMidtransService::SERVICE_KEY,
            PaymentSnapVAMidtransService::SERVICE_KEY => PaymentSnapVAMidtransService::SERVICE_KEY,
            PaymentQRISMidtransService::SERVICE_KEY,
            PaymentQRISMidtransService::LEGACY_SERVICE_KEY => PaymentQRISMidtransService::SERVICE_KEY,
            PaymentGoPayMidtransService::SERVICE_KEY => PaymentGoPayMidtransService::SERVICE_KEY,
            PaymentOverTheCounterMidtransService::SERVICE_KEY => PaymentOverTheCounterMidtransService::SERVICE_KEY,
            default => null,
        };
    }
}
