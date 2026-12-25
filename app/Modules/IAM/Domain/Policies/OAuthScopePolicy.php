<?php

namespace App\Modules\IAM\Domain\Policies;

use App\Modules\IAM\Infrastructure\Eloquent\IamOauthScopes;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;

final class OAuthScopePolicy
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

    public function view(Authenticatable $actor, IamOauthScopes $oauthScope): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($oauthScope);
    }

    public function create(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }

    public function update(Authenticatable $actor, IamOauthScopes $oauthScope): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($oauthScope)
            && ! $this->isSystemRecord($oauthScope);
    }

    public function delete(Authenticatable $actor, IamOauthScopes $oauthScope): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($oauthScope)
            && ! $this->isSystemRecord($oauthScope);
    }

    public function activate(Authenticatable $actor, IamOauthScopes $oauthScope): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($oauthScope)
            && ! $this->isSystemRecord($oauthScope);
    }

    public function deactivate(Authenticatable $actor, IamOauthScopes $oauthScope): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($oauthScope)
            && ! $this->isSystemRecord($oauthScope);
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
