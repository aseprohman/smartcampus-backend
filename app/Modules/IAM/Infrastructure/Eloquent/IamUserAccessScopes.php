<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IamUserAccessScopes extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'iam_user_access_scopes';

    public function user(): BelongsTo
    {
        return $this->belongsTo(IamUsers::class, 'id_iam_users')->withTrashed();
    }

    public function accessScopeType(): BelongsTo
    {
        return $this->belongsTo(IamAccessScopeTypes::class, 'id_iam_access_scope_types');
    }

    public function scopeForUser(Builder $query, string $userId): Builder
    {
        return $query->where('id_iam_users', (int) $userId);
    }

    public function scopeForScopeType(Builder $query, string $accessScopeTypeId): Builder
    {
        return $query->where('id_iam_access_scope_types', (int) $accessScopeTypeId);
    }

    public function scopeForValue(Builder $query, string $scopeValue): Builder
    {
        return $query->where('scope_value', $scopeValue);
    }
}
