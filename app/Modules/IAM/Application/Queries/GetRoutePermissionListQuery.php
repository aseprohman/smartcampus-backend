<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Domain\Contracts\RoutePermissionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetRoutePermissionListQuery
{
    public function __construct(
        private RoutePermissionRepositoryInterface $routePermissions
    ) {}

    public function execute(array $criteria = []): LengthAwarePaginator
    {
        return $this->routePermissions->paginate(
            criteria: $criteria,
            perPage: max((int) ($criteria['per_page'] ?? 15), 1),
            page: max((int) ($criteria['page'] ?? 1), 1),
        );
    }
}
