<?php

namespace App\Modules\IAM\Application\Actions;

use App\Modules\IAM\Application\Services\IdentityProviderService;
use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;

final class DisableIdentityProviderAction
{
    public function __construct(
        private readonly IdentityProviderService $identityProviderService,
    ) {}

    public function execute(IamIdentityProviders $provider, ?string $actorId = null): IamIdentityProviders
    {
        return $this->identityProviderService->disable($provider, $actorId);
    }
}
