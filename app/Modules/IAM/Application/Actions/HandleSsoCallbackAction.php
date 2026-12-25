<?php

namespace App\Modules\IAM\Application\Actions;

use App\Modules\IAM\Application\DTO\SsoCallbackData;
use App\Modules\IAM\Application\Services\SsoProviderService;

final class HandleSsoCallbackAction
{
    public function __construct(
        private readonly SsoProviderService $ssoProviders,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(string $providerCode, SsoCallbackData $data, array $context = []): array
    {
        return $this->ssoProviders->handleCallback($providerCode, $data, $context);
    }
}
