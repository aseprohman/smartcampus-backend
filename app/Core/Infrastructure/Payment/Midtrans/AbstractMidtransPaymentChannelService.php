<?php

namespace App\Core\Infrastructure\Payment\Midtrans;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Application\Payment\CreatePaymentChargeRequest;
use App\Core\Application\Payment\PaymentChargeResult;
use App\Core\Application\Payment\PaymentStatusResult;
use App\Core\Application\Payment\PaymentVendorCredentials;
use App\Core\Domain\Contracts\Payment\PaymentChannelServiceInterface;
use App\Core\Domain\Contracts\Payment\PaymentGatewayClientInterface;
use App\Core\Domain\Contracts\Payment\PaymentVendorCredentialResolverInterface;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;

abstract class AbstractMidtransPaymentChannelService implements PaymentChannelServiceInterface
{
    public function __construct(
        protected readonly PaymentGatewayClientInterface $gatewayClient,
        protected readonly PaymentVendorCredentialResolverInterface $credentialResolver,
        protected readonly MidtransPaymentPayloadNormalizer $payloadNormalizer,
    ) {}

    abstract public static function serviceKey(): string;

    /** @return list<string> */
    abstract public static function serviceKeys(): array;

    /**
     * @return array<string, mixed>
     */
    abstract protected function buildChargePayload(
        CreatePaymentChargeRequest $request,
        MPaymentChannel $channel,
        PaymentVendorCredentials $credentials,
    ): array;

    public function charge(CreatePaymentChargeRequest $request): PaymentChargeResult
    {
        $channel = $this->resolveChannel($request->paymentChannelId);
        $credentials = $this->credentialResolver->resolveForVendor($this->vendorCode($channel));

        $raw = $this->gatewayClient->charge(
            $credentials,
            $this->buildChargePayload($request, $channel, $credentials)
        );

        return $this->payloadNormalizer->normalizeChargeResult($raw);
    }

    public function status(string $orderId, int $paymentChannelId): PaymentStatusResult
    {
        $channel = $this->resolveChannel($paymentChannelId);
        $credentials = $this->credentialResolver->resolveForVendor($this->vendorCode($channel));
        $raw = $this->gatewayClient->status($credentials, $orderId);

        return $this->payloadNormalizer->normalizeStatusResult($raw);
    }

    protected function resolveChannel(int $paymentChannelId): MPaymentChannel
    {
        $channel = MPaymentChannel::query()
            ->with(['paymentVendor', 'metodePembayaran'])
            ->find($paymentChannelId);

        if (! $channel instanceof MPaymentChannel) {
            throw new ApiException(
                'Payment channel not found.',
                404,
                ErrorCode::NOT_FOUND->value
            );
        }

        if (! (bool) $channel->is_active) {
            throw new ApiException(
                'Payment channel is inactive.',
                422,
                ErrorCode::VALIDATION_ERROR->value
            );
        }

        if (! (bool) ($channel->paymentVendor?->is_active ?? false)) {
            throw new ApiException(
                'Payment vendor is inactive.',
                422,
                ErrorCode::VALIDATION_ERROR->value
            );
        }

        $info = is_array($channel->info) ? $channel->info : [];
        $gateway = strtolower(trim((string) ($info['gateway'] ?? '')));
        $serviceKey = strtolower(trim((string) ($info['service_key'] ?? '')));

        if ($gateway !== 'midtrans') {
            throw new ApiException(
                'Selected payment channel is not configured for Midtrans.',
                422,
                ErrorCode::VALIDATION_ERROR->value
            );
        }

        if (! in_array($serviceKey, static::serviceKeys(), true)) {
            throw new ApiException(
                'Selected payment channel does not match the requested payment service.',
                422,
                ErrorCode::VALIDATION_ERROR->value
            );
        }

        return $channel;
    }

    protected function vendorCode(MPaymentChannel $channel): string
    {
        $vendorCode = strtoupper(trim((string) ($channel->paymentVendor?->vendor_code ?? '')));

        if ($vendorCode === '') {
            throw new ApiException(
                'Selected payment channel does not have a payment vendor code.',
                422,
                ErrorCode::VALIDATION_ERROR->value,
            );
        }

        return $vendorCode;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function withSharedPayload(array $payload, CreatePaymentChargeRequest $request): array
    {
        $paymentInformation = $this->paymentInformation($request);
        $channel = $this->resolveChannel($request->paymentChannelId);
        $serviceFee = (new MidtransServiceFeeCalculator)->calculate(
            $channel,
            $request->grossAmount,
            $request->amountIncludesServiceFee,
        );
        $result = array_merge([
            'transaction_details' => [
                'order_id' => $request->orderId,
                'gross_amount' => $serviceFee->chargedAmount,
            ],
        ], $payload);

        if (is_array($request->customerDetails) && $request->customerDetails !== []) {
            $result['customer_details'] = $request->customerDetails;
        }

        $itemDetails = is_array($request->itemDetails) ? $request->itemDetails : [];
        if ($itemDetails === [] && ($paymentInformation !== null || ! $request->amountIncludesServiceFee)) {
            $itemDetails[] = [
                'id' => 'CAMPUS-BILL',
                'price' => $request->grossAmount,
                'quantity' => 1,
                'name' => $this->limitText($paymentInformation ?? 'Campus bill', 50),
            ];
        }

        if (! $request->amountIncludesServiceFee && $serviceFee->serviceFeeAmount > 0) {
            $itemDetails[] = [
                'id' => 'SERVICE-FEE',
                'price' => $serviceFee->serviceFeeAmount,
                'quantity' => 1,
                'name' => 'Biaya layanan',
            ];
        }

        if ($itemDetails !== []) {
            $result['item_details'] = $itemDetails;
        }

        if ($paymentInformation !== null) {
            $result['custom_field1'] = $this->limitText($paymentInformation, 255);
        }

        if (is_array($request->customFields) && $request->customFields !== []) {
            foreach (['custom_field1', 'custom_field2', 'custom_field3'] as $field) {
                if (array_key_exists($field, $request->customFields)) {
                    $result[$field] = $request->customFields[$field];
                }
            }
        }

        return $result;
    }

    protected function paymentInformation(CreatePaymentChargeRequest $request): ?string
    {
        $information = trim((string) $request->paymentInformation);

        return $information !== '' ? $information : null;
    }

    protected function limitText(string $value, int $length): string
    {
        return mb_substr(trim($value), 0, $length);
    }
}
