<?php

namespace App\Modules\IAM\Application\Services;

final class UserPermissionCacheInvalidationService
{
    public function __construct(
        private readonly IamCacheService $cacheService,
    ) {}

    public function invalidateByUid(?string $uid): void
    {
        $uid = trim((string) $uid);

        if ($uid === '') {
            return;
        }

        $this->cacheService->deleteCurrentUserPermissionCacheKeys($uid);
    }
}
