<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Domain\Contracts\IamRolePermissionsRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

final readonly class GetIamRolePermissionsDetailQuery
{
    public function __construct(
        private IamRolePermissionsRepositoryInterface $repository,
    ) {}

    public function execute(string $id): ?Model
    {
        return $this->repository->findById(trim($id));
    }
}
