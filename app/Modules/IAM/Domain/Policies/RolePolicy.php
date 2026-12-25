<?php

namespace App\Modules\IAM\Domain\Policies;

use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;

final class RolePolicy
{
    use HandlesAuthorization;

    public function __construct(
        private readonly IamActorResolver $actors,
    ) {}

    public function before(Authenticatable $actor, string $ability): ?bool
    {
        return $this->isSystemActor($actor) ? true : null;
    }

    public function viewAny(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }

    public function view(Authenticatable $actor, IamRoles $role): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($role);
    }

    public function create(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }

    public function update(Authenticatable $actor, IamRoles $role): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($role)
            && ! $this->isLocked($role)
            && (
                ! $this->isSystemRecord($role)
                || $this->actors->actorIsSuperAdmin($actor instanceof IamUsers ? $actor : null)
            );
    }

    public function delete(Authenticatable $actor, IamRoles $role): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($role)
            && ! $this->isLocked($role)
            && ! $this->isSystemRecord($role);
    }

    public function restore(Authenticatable $actor, IamRoles $role): bool
    {
        return $this->isActiveActor($actor)
            && $this->isDeleted($role)
            && ! $this->isSystemRecord($role);
    }

    public function forceDelete(Authenticatable $actor, IamRoles $role): bool
    {
        return $this->isActiveActor($actor)
            && $this->isDeleted($role)
            && ! $this->isSystemRecord($role);
    }

    public function replacePermissions(Authenticatable $actor, IamRoles $role, ?IamPermissions $permission = null): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($role)
            && ! $this->isLocked($role)
            && ($permission === null || (! $this->isDeleted($permission) && $this->isAssignable($permission)));
    }

    public function viewAccessScopeRules(Authenticatable $actor, IamRoles $role): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($role);
    }

    public function replaceAccessScopeRules(Authenticatable $actor, IamRoles $role): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($role)
            && ! $this->isLocked($role)
            && ! $this->isSystemRecord($role)
            && $this->isAssignable($role);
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

    private function isLocked(mixed $model): bool
    {
        return data_get($model, 'is_lock') === true;
    }

    private function isAssignable(mixed $model): bool
    {
        $isAssignable = data_get($model, 'is_assignable');

        return $isAssignable === null || $isAssignable === true;
    }
}
