<?php

namespace App\Core\Infrastructure\Payment\Midtrans;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Application\Payment\PaymentVendorCredentials;
use App\Core\Domain\Contracts\Payment\PaymentVendorCredentialResolverInterface;
use App\Core\Shared\Enums\ErrorCode;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class EnvMidtransVendorCredentialResolver implements PaymentVendorCredentialResolverInterface
{
    private const SYSTEM_CONFIG_CATEGORY_ID = 2;

    public function resolveForVendor(string $vendorCode): PaymentVendorCredentials
    {
        $normalizedVendorCode = strtoupper(trim($vendorCode));
        $databaseConfig = $this->databaseConfig($normalizedVendorCode);
        $environmentConfig = config("payment.midtrans.vendors.{$normalizedVendorCode}");
        $config = $databaseConfig === null
            ? $environmentConfig
            : array_merge(is_array($environmentConfig) ? $environmentConfig : [], $databaseConfig);

        if (! is_array($config)) {
            throw new ApiException(
                sprintf('Midtrans configuration for vendor [%s] is not available.', $normalizedVendorCode),
                503,
                ErrorCode::SERVICE_UNAVAILABLE->value
            );
        }

        $serverKey = trim((string) ($config['server_key'] ?? ''));

        if ($serverKey === '') {
            throw new ApiException(
                sprintf('Midtrans server key for vendor [%s] is not configured.', $normalizedVendorCode),
                503,
                ErrorCode::SERVICE_UNAVAILABLE->value
            );
        }

        $clientKey = trim((string) ($config['client_key'] ?? ''));
        $merchantId = trim((string) ($config['merchant_id'] ?? ''));

        return new PaymentVendorCredentials(
            vendorCode: $normalizedVendorCode,
            serverKey: $serverKey,
            clientKey: $clientKey !== '' ? $clientKey : null,
            merchantId: $merchantId !== '' ? $merchantId : null,
            isProduction: (bool) ($config['is_production'] ?? false),
            is3ds: (bool) ($config['is_3ds'] ?? false),
        );
    }

    /** @return array<string, mixed>|null */
    private function databaseConfig(string $vendorCode): ?array
    {
        try {
            $rows = DB::table('system_config_params')
                ->where('id_config_categories', self::SYSTEM_CONFIG_CATEGORY_ID)
                ->whereIn('config_key', [
                    'midtrans_server_key',
                    'midtrans_client_key',
                    'midtrans_merchant_id',
                ])
                ->where('is_active', true)
                ->get(['config_key', 'config_value', 'is_masking']);
        } catch (QueryException $exception) {
            if ($exception->getCode() === '42P01') {
                return null;
            }

            throw $exception;
        }

        if ($rows->isEmpty()) {
            return null;
        }

        $values = [];
        foreach ($rows as $row) {
            $key = substr((string) $row->config_key, strlen('midtrans_'));
            $value = $row->config_value;

            if ((bool) $row->is_masking && is_string($value) && $value !== '') {
                try {
                    $value = Crypt::decryptString($value);
                } catch (DecryptException) {
                    throw new ApiException(
                        sprintf('Midtrans credential for vendor [%s] cannot be decrypted.', $vendorCode),
                        503,
                        ErrorCode::SERVICE_UNAVAILABLE->value,
                    );
                }
            }

            $values[$key] = $value;
        }

        return [
            'server_key' => $values['server_key'] ?? null,
            'client_key' => $values['client_key'] ?? null,
            'merchant_id' => $values['merchant_id'] ?? null,
        ];
    }
}
