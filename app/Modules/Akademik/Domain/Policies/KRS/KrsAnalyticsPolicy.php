<?php

namespace App\Modules\Akademik\Domain\Policies\KRS;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;

final class KrsAnalyticsPolicy
{
    use HandlesAuthorization;

    public function before(Authenticatable $actor, string $ability): ?bool
    {
        return data_get($actor, 'is_system') === true ? true : null;
    }

    public function viewAny(Authenticatable $actor): bool
    {
        return data_get($actor, 'deleted_at') === null
            && data_get($actor, 'locked_at') === null
            && in_array(strtolower((string) (data_get($actor, 'status') ?? 'active')), ['', 'active'], true);
    }
}
