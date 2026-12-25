<?php

namespace App\Modules\IAM\Application\Actions;

use App\Modules\IAM\Application\Services\IdentityProviderService;
use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;

final class RestoreIdentityProviderAction
{
    public function __construct(
        private readonly IdentityProviderService $identityProviderService,
    ) {}

    public function execute(IamIdentityProviders $provider, ?string $actorId = null, ?string $reason = null): IamIdentityProviders
    {
        return $this->identityProviderService->restore($provider, $actorId, $reason);
    }
}
