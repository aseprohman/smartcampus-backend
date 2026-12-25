<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Domain\Contracts\PasswordPolicyRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;

final readonly class GetPasswordPolicyDetailQuery
{
    public function __construct(
        private PasswordPolicyRepositoryInterface $passwordPolicies
    ) {}

    public function execute(string $passwordPolicyId): ?IamPasswordPolicies
    {
        $passwordPolicy = $this->passwordPolicies->findById($passwordPolicyId);

        return $passwordPolicy instanceof IamPasswordPolicies ? $passwordPolicy : null;
    }
}
