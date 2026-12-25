<?php

namespace App\Modules\IAM\Domain\Policies;

use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;

final class PasswordPolicyPolicy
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

    public function view(Authenticatable $actor, IamPasswordPolicies $policy): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($policy);
    }

    public function create(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }

    public function update(Authenticatable $actor, IamPasswordPolicies $policy): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($policy);
    }

    public function delete(Authenticatable $actor, IamPasswordPolicies $policy): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($policy);
    }

    public function setDefault(Authenticatable $actor, IamPasswordPolicies $policy): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($policy) && $policy->isActive();
    }

    public function activate(Authenticatable $actor, IamPasswordPolicies $policy): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($policy);
    }

    public function deactivate(Authenticatable $actor, IamPasswordPolicies $policy): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($policy);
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
}
