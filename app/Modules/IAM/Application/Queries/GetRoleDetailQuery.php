<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Domain\Contracts\RoleRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

final readonly class GetRoleDetailQuery
{
    public function __construct(
        private RoleRepositoryInterface $roleRepository
    ) {}

    public function execute(string $id): ?Model
    {
        return $this->roleRepository->findById(trim($id));
    }
}
