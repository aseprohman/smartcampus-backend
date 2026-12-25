<?php

namespace App\Modules\IAM\Application\Services;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;

final class PermissionManualMutationGuardService
{
    public function assertCanDelete(IamPermissions $permission): void
    {
        if ((bool) $permission->is_generated || $permission->routePermissions()->exists()) {
            throw new ApiException(
                'Route-backed permission groups cannot be deleted manually.',
                422,
                ErrorCode::VALIDATION_ERROR->value
            );
        }
    }
}
