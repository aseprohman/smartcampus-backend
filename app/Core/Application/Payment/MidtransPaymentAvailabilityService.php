<?php

namespace App\Core\Application\Payment;

use App\Core\Domain\Contracts\Payment\MidtransPaymentAvailabilityInterface;
use App\Core\Domain\Contracts\Payment\PaymentGatewayClientInterface;
use App\Core\Domain\Contracts\Payment\PaymentVendorCredentialResolverInterface;
use Throwable;

final readonly class MidtransPaymentAvailabilityService implements MidtransPaymentAvailabilityInterface
{
    public function __construct(
        private PaymentGatewayClientInterface $gateway,
        private PaymentVendorCredentialResolverInterface $credentials,
    ) {}

    public function enabledPaymentCodes(): ?array
    {
        try {
            $preferences = $this->gateway->preferences($this->credentials->resolveForVendor('BCA'));
        } catch (Throwable) {
            return null;
        }

        $channels = is_array($preferences['payment_channels'] ?? null)
            ? $preferences['payment_channels']
            : [];

        return collect($channels)
            ->filter(static fn (mixed $channel): bool => is_array($channel) && ($channel['enabled'] ?? false) === true)
            ->map(static fn (array $channel): string => strtolower(trim((string) ($channel['name'] ?? ''))))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
