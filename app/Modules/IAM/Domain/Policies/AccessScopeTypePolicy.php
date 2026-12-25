<?php

namespace App\Modules\IAM\Domain\Policies;

use App\Modules\IAM\Infrastructure\Eloquent\IamAccessScopeTypes;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;

final class AccessScopeTypePolicy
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

    public function view(Authenticatable $actor, IamAccessScopeTypes $accessScopeType): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($accessScopeType);
    }

    public function create(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }

    public function update(Authenticatable $actor, IamAccessScopeTypes $accessScopeType): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($accessScopeType)
            && ! $this->isSystemRecord($accessScopeType);
    }

    public function delete(Authenticatable $actor, IamAccessScopeTypes $accessScopeType): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($accessScopeType)
            && ! $this->isSystemRecord($accessScopeType);
    }

    public function activate(Authenticatable $actor, IamAccessScopeTypes $accessScopeType): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($accessScopeType)
            && ! $this->isSystemRecord($accessScopeType);
    }

    public function deactivate(Authenticatable $actor, IamAccessScopeTypes $accessScopeType): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($accessScopeType)
            && ! $this->isSystemRecord($accessScopeType);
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
}
