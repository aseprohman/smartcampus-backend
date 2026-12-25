<?php

namespace App\Modules\Akademik\Domain\Policies\Kalender;

use App\Modules\Akademik\Infrastructure\Eloquent\Kalender\KalenderAkademik;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;

final class KalenderAkademikPolicy
{
    use HandlesAuthorization;

    public function before(Authenticatable $actor, string $ability): ?bool
    {
        return data_get($actor, 'is_system') === true ? true : null;
    }

    public function viewAny(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }

    public function view(Authenticatable $actor, KalenderAkademik $model): bool
    {
        return $this->isActiveActor($actor) && ! $model->trashed();
    }

    public function create(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }

    public function update(Authenticatable $actor, KalenderAkademik $model): bool
    {
        return $this->isActiveActor($actor) && ! $model->trashed();
    }

    public function delete(Authenticatable $actor, KalenderAkademik $model): bool
    {
        return $this->isActiveActor($actor) && ! $model->trashed();
    }

    private function isActiveActor(Authenticatable $actor): bool
    {
        if (data_get($actor, 'deleted_at') !== null || data_get($actor, 'locked_at') !== null) {
            return false;
        }

        $status = data_get($actor, 'status');

        return $status === null || strtolower(trim((string) $status)) === 'active';
    }
}
