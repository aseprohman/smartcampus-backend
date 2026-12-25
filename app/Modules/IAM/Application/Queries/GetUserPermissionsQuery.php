<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;

final readonly class GetUserPermissionsQuery
{
    public function __construct(
        private GetUserDetailQuery $users
    ) {}

    public function execute(string $userId): ?IamUsers
    {
        $user = $this->users->execute($userId);

        if (! $user instanceof IamUsers) {
            return null;
        }

        return $user->loadMissing(['directPermissions']);
    }
}
