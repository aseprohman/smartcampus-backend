<?php

namespace App\Modules\IAM\Domain\Policies;

use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;

final class OAuthClientPolicy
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

    public function view(Authenticatable $actor, OAuthClient $client): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($client);
    }

    public function create(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }

    public function update(Authenticatable $actor, OAuthClient $client): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($client)
            && $this->isMutableClient($client);
    }

    public function delete(Authenticatable $actor, OAuthClient $client): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($client)
            && $this->isMutableClient($client);
    }

    public function restore(Authenticatable $actor, OAuthClient $client): bool
    {
        return $this->isActiveActor($actor)
            && $this->isDeleted($client)
            && $this->isMutableClient($client);
    }

    public function forceDelete(Authenticatable $actor, OAuthClient $client): bool
    {
        return $this->isActiveActor($actor)
            && $this->isDeleted($client)
            && $this->isMutableClient($client);
    }

    public function rotateSecret(Authenticatable $actor, OAuthClient $client): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($client)
            && $this->isMutableClient($client)
            && $this->isActiveClient($client);
    }

    public function activate(Authenticatable $actor, OAuthClient $client): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($client)
            && $this->isMutableClient($client);
    }

    public function deactivate(Authenticatable $actor, OAuthClient $client): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($client)
            && $this->isMutableClient($client);
    }

    public function revoke(Authenticatable $actor, OAuthClient $client): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($client)
            && $this->isMutableClient($client);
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

    private function isMutableClient(OAuthClient $client): bool
    {
        return true;
    }

    private function isActiveClient(OAuthClient $client): bool
    {
        $expiresAt = data_get($client, 'expires_at');
        $revokedAt = data_get($client, 'revoked_at');
        $status = data_get($client, 'status');

        if ($revokedAt !== null) {
            return false;
        }

        if ($status !== null && strtolower(trim((string) $status)) !== 'active') {
            return false;
        }

        if ($expiresAt === null) {
            return true;
        }

        return strtotime((string) $expiresAt) >= strtotime((string) now());
    }
}
