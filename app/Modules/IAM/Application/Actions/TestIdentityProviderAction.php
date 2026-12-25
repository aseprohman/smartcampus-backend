<?php

namespace App\Modules\IAM\Application\Actions;

use App\Modules\IAM\Application\Services\IdentityProviderService;

final class TestIdentityProviderAction
{
    public function __construct(
        private readonly IdentityProviderService $identityProviderService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(array $data): array
    {
        return $this->identityProviderService->test($data);
    }
}
