<?php

namespace App\Modules\IAM\Domain\Support;

final class StudentRoleAccessPolicy
{
    /**
     * Student self-service permissions may mutate the student's own data.
     * Shared academic and reference endpoints must remain read-only.
     */
    public static function allows(string $permissionCode, string $method): bool
    {
        $permissionCode = strtolower(trim($permissionCode));
        $method = strtoupper(trim($method));

        if (str_starts_with($permissionCode, 'mahasiswa.me.')) {
            return true;
        }

        if (in_array($permissionCode, ['survey.my_surveys.index', 'survey.my_surveys.start'], true)) {
            return true;
        }

        $isSharedReadPermission = str_starts_with($permissionCode, 'akademik.')
            || str_starts_with($permissionCode, 'master.');

        return $isSharedReadPermission && in_array($method, ['GET', 'HEAD'], true);
    }
}
