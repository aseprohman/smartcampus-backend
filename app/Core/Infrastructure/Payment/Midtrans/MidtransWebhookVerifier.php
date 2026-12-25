<?php

namespace App\Core\Infrastructure\Payment\Midtrans;

use App\Core\Domain\Contracts\Payment\PaymentVendorCredentialResolverInterface;
use App\Core\Domain\Contracts\Payment\PaymentWebhookVerifierInterface;
use App\Core\Application\Payment\VerifiedPaymentWebhook;

final readonly class MidtransWebhookVerifier implements PaymentWebhookVerifierInterface
{
    public function __construct(
        private PaymentVendorCredentialResolverInterface $credentialResolver,
        private MidtransPaymentPayloadNormalizer $payloadNormalizer,
    ) {}

    /**
     * @param array<string, mixed> $payload
     */
    public function verify(array $payload, string $vendorCode): VerifiedPaymentWebhook
    {
        $credentials = $this->credentialResolver->resolveForVendor($vendorCode);

        $rawSignature = (string) ($payload['order_id'] ?? '')
            .(string) ($payload['status_code'] ?? '')
            .(string) ($payload['gross_amount'] ?? '')
            .$credentials->serverKey;

        $expectedSignature = hash('sha512', $rawSignature);
        $providedSignature = strtolower(trim((string) ($payload['signature_key'] ?? '')));

        return $this->payloadNormalizer->normalizeWebhook(
            $payload,
            $providedSignature !== '' && hash_equals($expectedSignature, $providedSignature)
        );
    }
}
