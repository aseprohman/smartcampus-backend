<?php

namespace App\Core\Infrastructure\Payment\Midtrans;

use App\Core\Application\Payment\PaymentChargeResult;
use App\Core\Application\Payment\PaymentStatusResult;
use App\Core\Application\Payment\VerifiedPaymentWebhook;

final class MidtransPaymentPayloadNormalizer
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function normalizeChargeResult(array $payload): PaymentChargeResult
    {
        $actions = $this->mapActions($payload);

        return new PaymentChargeResult(
            orderId: (string) ($payload['order_id'] ?? ''),
            transactionId: $this->nullableString($payload['transaction_id'] ?? null),
            externalStatus: $this->nullableString($payload['transaction_status'] ?? null),
            normalizedStatus: $this->normalizeStatus($payload),
            paymentType: $this->nullableString($payload['payment_type'] ?? null),
            expiresAt: $this->nullableString($payload['expiry_time'] ?? null),
            virtualAccount: $this->extractVirtualAccount($payload),
            paymentCode: $this->nullableString($payload['payment_code'] ?? null),
            qrCodeUrl: $actions['qr_code_url'],
            deeplinkUrl: $actions['deeplink_url'],
            statusUrl: $actions['status_url'],
            cancelUrl: $actions['cancel_url'],
            raw: $payload,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function normalizeStatusResult(array $payload): PaymentStatusResult
    {
        return new PaymentStatusResult(
            orderId: (string) ($payload['order_id'] ?? ''),
            transactionId: $this->nullableString($payload['transaction_id'] ?? null),
            externalStatus: $this->nullableString($payload['transaction_status'] ?? null),
            normalizedStatus: $this->normalizeStatus($payload),
            paymentType: $this->nullableString($payload['payment_type'] ?? null),
            raw: $payload,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function normalizeWebhook(array $payload, bool $isValid): VerifiedPaymentWebhook
    {
        return new VerifiedPaymentWebhook(
            isValid: $isValid,
            orderId: (string) ($payload['order_id'] ?? ''),
            transactionId: $this->nullableString($payload['transaction_id'] ?? null),
            paymentType: $this->nullableString($payload['payment_type'] ?? null),
            externalStatus: $this->nullableString($payload['transaction_status'] ?? null),
            normalizedStatus: $this->normalizeStatus($payload),
            signatureKey: $this->nullableString($payload['signature_key'] ?? null),
            raw: $payload,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function normalizeStatus(array $payload): string
    {
        $transactionStatus = strtolower(trim((string) ($payload['transaction_status'] ?? 'unknown')));
        $fraudStatus = strtolower(trim((string) ($payload['fraud_status'] ?? '')));

        return match ($transactionStatus) {
            'capture' => $fraudStatus === 'challenge' ? 'challenge' : 'paid',
            'settlement' => 'paid',
            'pending' => 'pending',
            'authorize' => 'authorized',
            'deny', 'cancel', 'expire', 'failure' => 'failed',
            'refund', 'partial_refund', 'chargeback', 'partial_chargeback' => 'refunded',
            default => $transactionStatus !== '' ? $transactionStatus : 'unknown',
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    private function extractVirtualAccount(array $payload): ?array
    {
        $vaNumbers = $payload['va_numbers'] ?? null;

        if (is_array($vaNumbers) && isset($vaNumbers[0]) && is_array($vaNumbers[0])) {
            return $vaNumbers[0];
        }

        if (isset($payload['permata_va_number'])) {
            return [
                'bank' => 'permata',
                'va_number' => $payload['permata_va_number'],
            ];
        }

        if (isset($payload['bill_key']) || isset($payload['biller_code'])) {
            return [
                'bank' => 'mandiri',
                'bill_key' => $this->nullableString($payload['bill_key'] ?? null),
                'biller_code' => $this->nullableString($payload['biller_code'] ?? null),
            ];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{qr_code_url:?string,deeplink_url:?string,status_url:?string,cancel_url:?string}
     */
    private function mapActions(array $payload): array
    {
        $result = [
            'qr_code_url' => null,
            'deeplink_url' => null,
            'status_url' => null,
            'cancel_url' => null,
        ];

        $actions = $payload['actions'] ?? null;

        if (! is_array($actions)) {
            return $result;
        }

        foreach ($actions as $action) {
            if (! is_array($action)) {
                continue;
            }

            $name = strtolower(trim((string) ($action['name'] ?? '')));
            $url = $this->nullableString($action['url'] ?? null);

            if ($url === null) {
                continue;
            }

            if (str_contains($name, 'qr')) {
                $result['qr_code_url'] = $url;

                continue;
            }

            if (str_contains($name, 'deep')) {
                $result['deeplink_url'] = $url;

                continue;
            }

            if (str_contains($name, 'status')) {
                $result['status_url'] = $url;

                continue;
            }

            if (str_contains($name, 'cancel')) {
                $result['cancel_url'] = $url;
            }
        }

        return $result;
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
