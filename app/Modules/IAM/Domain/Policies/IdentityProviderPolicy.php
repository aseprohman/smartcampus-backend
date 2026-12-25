<?php

namespace App\Modules\IAM\Domain\Policies;

use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;

final class IdentityProviderPolicy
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

    public function view(Authenticatable $actor, IamIdentityProviders $provider): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($provider);
    }

    public function create(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }

    public function update(Authenticatable $actor, IamIdentityProviders $provider): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($provider);
    }

    public function delete(Authenticatable $actor, IamIdentityProviders $provider): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($provider);
    }

    public function restore(Authenticatable $actor, IamIdentityProviders $provider): bool
    {
        return $this->isActiveActor($actor) && $this->isDeleted($provider);
    }

    public function forceDelete(Authenticatable $actor, IamIdentityProviders $provider): bool
    {
        return $this->isActiveActor($actor) && $this->isDeleted($provider);
    }

    public function enable(Authenticatable $actor, IamIdentityProviders $provider): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($provider);
    }

    public function disable(Authenticatable $actor, IamIdentityProviders $provider): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($provider);
    }

    public function test(Authenticatable $actor, IamIdentityProviders $provider): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($provider);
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
