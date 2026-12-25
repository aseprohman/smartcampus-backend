<?php

namespace App\Modules\IAM\Domain\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

interface PasswordPolicyRepositoryInterface
{
    public function findById(string $id): ?Model;

    public function findByCode(string $code): ?Model;

    public function findDefault(): ?Model;

    public function findActiveDefault(): ?Model;

    public function paginate(array $criteria = [], int $perPage = 15, int $page = 1): LengthAwarePaginator;
}
