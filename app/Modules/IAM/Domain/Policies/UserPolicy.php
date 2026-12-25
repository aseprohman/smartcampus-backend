<?php

namespace App\Modules\IAM\Domain\Policies;

use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;

final class UserPolicy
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

    public function view(Authenticatable $actor, IamUsers $user): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($user);
    }

    public function create(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }

    public function update(Authenticatable $actor, IamUsers $user): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($user)
            && ! $this->isSystemRecord($user);
    }

    public function delete(Authenticatable $actor, IamUsers $user): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($user)
            && ! $this->isSystemRecord($user);
    }

    public function restore(Authenticatable $actor, IamUsers $user): bool
    {
        return $this->isActiveActor($actor)
            && $this->isDeleted($user)
            && ! $this->isSystemRecord($user);
    }

    public function forceDelete(Authenticatable $actor, IamUsers $user): bool
    {
        return $this->isActiveActor($actor)
            && $this->isDeleted($user)
            && ! $this->isSystemRecord($user);
    }

    public function activate(Authenticatable $actor, IamUsers $user): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($user) && ! $this->isSystemRecord($user);
    }

    public function deactivate(Authenticatable $actor, IamUsers $user): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($user) && ! $this->isSystemRecord($user);
    }

    public function lock(Authenticatable $actor, IamUsers $user): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($user) && ! $this->isSystemRecord($user);
    }

    public function unlock(Authenticatable $actor, IamUsers $user): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($user) && ! $this->isSystemRecord($user);
    }

    public function forcePasswordReset(Authenticatable $actor, IamUsers $user): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($user) && ! $this->isSystemRecord($user);
    }

    public function assignRole(Authenticatable $actor, IamUsers $user, IamRoles $role): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($user)
            && ! $this->isDeleted($role)
            && ! $this->isSystemRecord($user)
            && $this->isAssignable($user)
            && $this->isAssignable($role);
    }

    public function revokeRole(Authenticatable $actor, IamUsers $user, IamRoles $role): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($user)
            && ! $this->isDeleted($role)
            && ! $this->isSystemRecord($user);
    }

    public function replaceRoles(Authenticatable $actor, IamUsers $user): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($user)
            && ! $this->isSystemRecord($user)
            && $this->isAssignable($user);
    }

    public function replaceScopes(Authenticatable $actor, IamUsers $user): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($user)
            && ! $this->isSystemRecord($user);
    }

    public function viewPermissions(Authenticatable $actor, IamUsers $user): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($user);
    }

    public function viewProfile(Authenticatable $actor, IamUsers $user): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($user);
    }

    public function replacePermissions(Authenticatable $actor, IamUsers $user): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($user)
            && ! $this->isSystemRecord($user);
    }

    public function updateProfile(Authenticatable $actor, IamUsers $user): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($user)
            && ! $this->isSystemRecord($user);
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
