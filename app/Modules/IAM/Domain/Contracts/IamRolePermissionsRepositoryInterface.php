<?php

namespace App\Modules\IAM\Domain\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

interface IamRolePermissionsRepositoryInterface
{
    /**
     * @param array{
     *     search?: string|null,
     *     filters?: array<string, mixed>,
     *     sort?: array<string, string>|array<int, string>|string|null
     * } $criteria
     */
    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator;

    public function findById(string $id): ?Model;
}
