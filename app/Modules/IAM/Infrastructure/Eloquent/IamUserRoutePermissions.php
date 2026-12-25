<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class IamUserRoutePermissions extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'iam_user_route_permissions';

    protected function casts(): array
    {
        return [
            'is_allowed' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(IamUsers::class, 'id_iam_users')->withTrashed();
    }

    public function routePermission(): BelongsTo
    {
        return $this->belongsTo(IamRoutesPermissions::class, 'id_iam_routes_permissions');
    }

    public function scopeForUser(Builder $query, string $userId): Builder
    {
        return $query->where('id_iam_users', (int) $userId);
    }
}
