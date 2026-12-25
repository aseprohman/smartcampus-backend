<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Queries\AccessManagementQueryService;
use Illuminate\Http\JsonResponse;

final class AccessManagementController extends ApiController
{
    public function summary(AccessManagementQueryService $query): JsonResponse
    {
        return $this->success($query->summary(), 'IAM access management summary retrieved successfully.');
    }

    public function user(string $userId, AccessManagementQueryService $query): JsonResponse
    {
        $overview = $query->user($userId);

        return $overview === null
            ? $this->error('User not found.', 404)
            : $this->success($overview, 'User access overview retrieved successfully.');
    }

    public function role(string $roleId, AccessManagementQueryService $query): JsonResponse
    {
        $overview = $query->role($roleId);

        return $overview === null
            ? $this->error('Role not found.', 404)
            : $this->success($overview, 'Role access overview retrieved successfully.');
    }

    public function permission(string $permissionId, AccessManagementQueryService $query): JsonResponse
    {
        $usage = $query->permission($permissionId);

        return $usage === null
            ? $this->error('Permission not found.', 404)
            : $this->success($usage, 'Permission usage retrieved successfully.');
    }
}
