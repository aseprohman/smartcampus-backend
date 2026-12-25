<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Domain\Contracts\RoutePermissionRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

final readonly class GetRoutePermissionDetailQuery
{
    public function __construct(
        private RoutePermissionRepositoryInterface $routePermissions
    ) {}

    public function execute(string $routePermissionId): ?Model
    {
        return $this->routePermissions->findById(trim($routePermissionId));
    }

    public function findByMethodAndUriPattern(string $method, string $uriPattern): ?Model
    {
        return $this->routePermissions->findByMethodAndUriPattern($method, $uriPattern);
    }
}
