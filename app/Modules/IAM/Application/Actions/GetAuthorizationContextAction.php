<?php

namespace App\Modules\IAM\Application\Actions;

use App\Modules\IAM\Application\Services\AuthorizationContextResponseBuilder;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;

final class GetAuthorizationContextAction
{
    public function __construct(
        private readonly AuthorizationContextResponseBuilder $builder,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(IamUsers $user): array
    {
        return $this->builder->build($user);
    }
}
