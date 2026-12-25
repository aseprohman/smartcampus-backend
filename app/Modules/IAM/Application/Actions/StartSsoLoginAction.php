<?php

namespace App\Modules\IAM\Application\Actions;

use App\Modules\IAM\Application\DTO\SsoAuthorizationStartResult;
use App\Modules\IAM\Application\DTO\StartSsoLoginData;
use App\Modules\IAM\Application\Services\SsoProviderService;

final class StartSsoLoginAction
{
    public function __construct(
        private readonly SsoProviderService $ssoProviders,
    ) {}

    public function __invoke(string $providerCode, StartSsoLoginData $data, array $context = []): SsoAuthorizationStartResult
    {
        return $this->ssoProviders->startAuthorization($providerCode, $data, $context);
    }
}
