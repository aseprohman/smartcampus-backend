<?php

namespace App\Modules\IAM\Domain\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface RoutePermissionRepositoryInterface
{
    public function findById(string $id): ?Model;

    public function findByMethodAndUriPattern(string $method, string $uriPattern): ?Model;

    /**
     * @return Collection<int, Model>
     */
    public function findByPermissionCode(string $permissionCode): Collection;

    public function paginate(array $criteria = [], int $perPage = 15, int $page = 1): LengthAwarePaginator;
}
