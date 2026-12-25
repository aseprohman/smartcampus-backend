<?php

namespace App\Core\Infrastructure\Payment\Midtrans;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Application\Payment\PaymentVendorCredentials;
use App\Core\Domain\Contracts\Payment\PaymentGatewayClientInterface;
use App\Core\Shared\Enums\ErrorCode;
use Illuminate\Support\Facades\Http;
use Midtrans\Config;
use Midtrans\CoreApi;
use Midtrans\Snap;
use Midtrans\Transaction;
use Throwable;

final class MidtransApiGatewayClient implements PaymentGatewayClientInterface
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function charge(PaymentVendorCredentials $credentials, array $payload): array
    {
        try {
            return $this->withCredentials($credentials, static fn (): array => self::toArray(CoreApi::charge($payload)));
        } catch (Throwable $throwable) {
            throw new ApiException(
                'Midtrans charge request failed.',
                503,
                ErrorCode::SERVICE_UNAVAILABLE->value,
                previous: $throwable
            );
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function checkout(PaymentVendorCredentials $credentials, array $payload): array
    {
        try {
            return $this->withCredentials($credentials, static fn (): array => self::toArray(Snap::createTransaction($payload)));
        } catch (Throwable $throwable) {
            throw new ApiException(
                'Midtrans checkout request failed.',
                503,
                ErrorCode::SERVICE_UNAVAILABLE->value,
                previous: $throwable
            );
        }
    }

    public function preferences(PaymentVendorCredentials $credentials): array
    {
        $url = $credentials->isProduction
            ? 'https://app.midtrans.com/snap/v3/merchant-preferences'
            : 'https://app.sandbox.midtrans.com/snap/v3/merchant-preferences';

        try {
            $payload = Http::withBasicAuth($credentials->serverKey, '')
                ->acceptJson()
                ->get($url)
                ->throw()
                ->json();

            return is_array($payload) ? $payload : [];
        } catch (Throwable $throwable) {
            throw new ApiException(
                'Midtrans preferences request failed.',
                503,
                ErrorCode::SERVICE_UNAVAILABLE->value,
                previous: $throwable,
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function status(PaymentVendorCredentials $credentials, string $orderId): array
    {
        try {
            return $this->withCredentials($credentials, static fn (): array => self::toArray(Transaction::status($orderId)));
        } catch (Throwable $throwable) {
            throw new ApiException(
                'Midtrans status request failed.',
                503,
                ErrorCode::SERVICE_UNAVAILABLE->value,
                previous: $throwable
            );
        }
    }

    /**
     * @template T
     *
     * @param  callable():T  $callback
     * @return T
     */
    private function withCredentials(PaymentVendorCredentials $credentials, callable $callback): mixed
    {
        $previousState = [
            'server_key' => Config::$serverKey,
            'client_key' => Config::$clientKey,
            'is_production' => Config::$isProduction,
            'is_3ds' => Config::$is3ds,
            'append_notif_url' => Config::$appendNotifUrl,
            'override_notif_url' => Config::$overrideNotifUrl,
            'payment_idempotency_key' => Config::$paymentIdempotencyKey,
            'curl_options' => Config::$curlOptions,
        ];

        Config::$serverKey = $credentials->serverKey;
        Config::$clientKey = $credentials->clientKey;
        Config::$isProduction = $credentials->isProduction;
        Config::$is3ds = $credentials->is3ds;
        Config::$appendNotifUrl = null;
        Config::$overrideNotifUrl = null;
        Config::$paymentIdempotencyKey = null;
        Config::$curlOptions = [];

        try {
            return $callback();
        } finally {
            Config::$serverKey = $previousState['server_key'];
            Config::$clientKey = $previousState['client_key'];
            Config::$isProduction = $previousState['is_production'];
            Config::$is3ds = $previousState['is_3ds'];
            Config::$appendNotifUrl = $previousState['append_notif_url'];
            Config::$overrideNotifUrl = $previousState['override_notif_url'];
            Config::$paymentIdempotencyKey = $previousState['payment_idempotency_key'];
            Config::$curlOptions = $previousState['curl_options'];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function toArray(mixed $payload): array
    {
        $decoded = json_decode(json_encode($payload, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }
}
