<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Http\Request;

final class IamActorResolver
{
    public function actor(?Request $request = null): ?IamUsers
    {
        $actor = $request?->user();

        return $actor instanceof IamUsers ? $actor : null;
    }

    public function actorId(?Request $request = null): ?string
    {
        $actor = $this->actor($request);
        $actorId = $actor?->uid;

        if ($actorId === null || trim((string) $actorId) === '') {
            $actorId = $actor?->getAuthIdentifier();
        }

        $actorId = $actorId === null ? null : trim((string) $actorId);

        return $actorId === '' ? null : $actorId;
    }

    public function isSuperAdmin(?Request $request = null): bool
    {
        return $this->actorIsSuperAdmin($this->actor($request));
    }

    public function actorIsSuperAdmin(?IamUsers $actor): bool
    {
        if (! $actor instanceof IamUsers) {
            return false;
        }

        $superAdminUserType = strtolower(trim((string) config('iam.super_admin.user_type', 'super_admin')));
        if (strtolower(trim((string) $actor->user_type)) === $superAdminUserType) {
            return true;
        }

        $superAdminRoleCode = strtolower(trim((string) config('iam.super_admin.role_code', 'super_admin')));

        return $actor->roles()
            ->whereRaw('LOWER(iam_roles.code) = ?', [$superAdminRoleCode])
            ->exists();
    }
}
