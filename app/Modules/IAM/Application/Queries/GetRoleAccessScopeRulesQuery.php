<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;

final readonly class GetRoleAccessScopeRulesQuery
{
    public function __construct(
        private GetRoleDetailQuery $roles
    ) {}

    public function execute(string $roleId): ?IamRoles
    {
        $role = $this->roles->execute($roleId);

        if (! $role instanceof IamRoles) {
            return null;
        }

        return $role->loadMissing(['accessScopeTypes']);
    }
}
