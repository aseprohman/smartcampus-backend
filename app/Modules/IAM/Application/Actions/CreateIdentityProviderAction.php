<?php

namespace App\Modules\IAM\Application\Actions;

use App\Modules\IAM\Application\DTO\CreateIdentityProviderData;
use App\Modules\IAM\Application\Services\IdentityProviderService;
use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;

final class CreateIdentityProviderAction
{
    public function __construct(
        private readonly IdentityProviderService $identityProviderService,
    ) {}

    public function execute(CreateIdentityProviderData $data, ?string $actorId = null): IamIdentityProviders
    {
        return $this->identityProviderService->create($data, $actorId);
    }
}
