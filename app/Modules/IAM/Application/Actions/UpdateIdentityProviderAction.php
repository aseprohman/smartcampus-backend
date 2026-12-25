<?php

namespace App\Modules\IAM\Application\Actions;

use App\Modules\IAM\Application\DTO\UpdateIdentityProviderData;
use App\Modules\IAM\Application\Services\IdentityProviderService;
use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;

final class UpdateIdentityProviderAction
{
    public function __construct(
        private readonly IdentityProviderService $identityProviderService,
    ) {}

    public function execute(IamIdentityProviders $provider, UpdateIdentityProviderData $data, ?string $actorId = null): IamIdentityProviders
    {
        return $this->identityProviderService->update($provider, $data, $actorId);
    }
}
