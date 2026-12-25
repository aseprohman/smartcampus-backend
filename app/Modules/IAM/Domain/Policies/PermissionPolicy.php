<?php

namespace App\Modules\IAM\Domain\Policies;

use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;

final class PermissionPolicy
{
    use HandlesAuthorization;

    public function before(Authenticatable $actor, string $ability): ?bool
    {
        return $this->isSystemActor($actor) ? true : null;
    }

    public function viewAny(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }

    public function view(Authenticatable $actor, IamPermissions $permission): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($permission);
    }

    public function create(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }

    public function update(Authenticatable $actor, IamPermissions $permission): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($permission)
            && ! $this->isSystemRecord($permission);
    }

    public function delete(Authenticatable $actor, IamPermissions $permission): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($permission)
            && ! $this->isSystemRecord($permission);
    }

    public function restore(Authenticatable $actor, IamPermissions $permission): bool
    {
        return $this->isActiveActor($actor)
            && $this->isDeleted($permission)
            && ! $this->isSystemRecord($permission);
    }

    public function forceDelete(Authenticatable $actor, IamPermissions $permission): bool
    {
        return $this->isActiveActor($actor)
            && $this->isDeleted($permission)
            && ! $this->isSystemRecord($permission);
    }

    public function syncRoutePermissions(Authenticatable $actor, IamPermissions $permission): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($permission)
            && ! $this->isSystemRecord($permission)
            && $this->isAssignable($permission);
    }

    private function isSystemActor(Authenticatable $actor): bool
    {
        return data_get($actor, 'is_system') === true;
    }

    private function isActiveActor(Authenticatable $actor): bool
    {
        if (data_get($actor, 'deleted_at') !== null) {
            return false;
        }

        if (data_get($actor, 'locked_at') !== null) {
            return false;
        }

        $status = data_get($actor, 'status');

        return $status === null || strtolower(trim((string) $status)) === 'active';
    }

    private function isDeleted(mixed $model): bool
    {
        return data_get($model, 'deleted_at') !== null;
    }

    private function isSystemRecord(mixed $model): bool
    {
        return data_get($model, 'is_system') === true;
    }

    private function isAssignable(mixed $model): bool
    {
        $isAssignable = data_get($model, 'is_assignable');

        return $isAssignable === null || $isAssignable === true;
    }
}
