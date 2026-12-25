<?php

namespace Tests\Unit\Payment;

use App\Core\Application\Payment\PaymentChannelServiceResolver;
use App\Core\Domain\Contracts\Payment\PaymentChannelServiceResolverInterface;
use App\Core\Domain\Contracts\Payment\PaymentGatewayClientInterface;
use App\Core\Domain\Contracts\Payment\PaymentVendorCredentialResolverInterface;
use App\Core\Domain\Contracts\Payment\PaymentWebhookVerifierInterface;
use App\Core\Infrastructure\Payment\Midtrans\EnvMidtransVendorCredentialResolver;
use App\Core\Infrastructure\Payment\Midtrans\MidtransApiGatewayClient;
use App\Core\Infrastructure\Payment\Midtrans\MidtransWebhookVerifier;
use Tests\TestCase;

final class CorePaymentBindingsTest extends TestCase
{
    public function test_core_payment_interfaces_are_bound_to_expected_implementations(): void
    {
        self::assertInstanceOf(
            PaymentChannelServiceResolver::class,
            $this->app->make(PaymentChannelServiceResolverInterface::class)
        );

        self::assertInstanceOf(
            MidtransApiGatewayClient::class,
            $this->app->make(PaymentGatewayClientInterface::class)
        );

        self::assertInstanceOf(
            EnvMidtransVendorCredentialResolver::class,
            $this->app->make(PaymentVendorCredentialResolverInterface::class)
        );

        self::assertInstanceOf(
            MidtransWebhookVerifier::class,
            $this->app->make(PaymentWebhookVerifierInterface::class)
        );
    }
}
