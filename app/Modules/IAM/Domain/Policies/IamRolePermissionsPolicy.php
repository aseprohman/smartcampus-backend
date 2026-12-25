<?php

namespace App\Modules\IAM\Domain\Policies;

use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;

final class IamRolePermissionsPolicy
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

    public function view(Authenticatable $actor, IamRolePermissions $model): bool
    {
        return $this->canAccessModel($actor, $model);
    }

    public function create(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }

    public function update(Authenticatable $actor, IamRolePermissions $model): bool
    {
        return $this->canMutateModel($actor, $model);
    }

    public function delete(Authenticatable $actor, IamRolePermissions $model): bool
    {
        return $this->canMutateModel($actor, $model);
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

    private function canAccessModel(Authenticatable $actor, mixed $model): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($model);
    }

    private function canMutateModel(Authenticatable $actor, mixed $model): bool
    {
        return $this->canAccessModel($actor, $model) && ! $this->isSystemRecord($model);
    }

    private function isDeleted(mixed $model): bool
    {
        return data_get($model, 'deleted_at') !== null;
    }

    private function isSystemRecord(mixed $model): bool
    {
        return data_get($model, 'is_system') === true;
    }
}
