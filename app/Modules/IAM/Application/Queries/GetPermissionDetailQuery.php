<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Domain\Contracts\PermissionRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

final readonly class GetPermissionDetailQuery
{
    public function __construct(
        private PermissionRepositoryInterface $permissions
    ) {}

    public function execute(string $permissionId): ?Model
    {
        return $this->permissions->findById(trim($permissionId));
    }
}
