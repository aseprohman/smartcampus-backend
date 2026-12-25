<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class IamOauthScopes extends Model
{
    use InteractsWithUuid;
    use SoftDeletes;

    protected $table = 'iam_oauth_scopes';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_system' => 'boolean',
            'metadata' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeSystem(Builder $query): Builder
    {
        return $query->where('is_system', true);
    }

    public function scopeDefault(Builder $query): Builder
    {
        return $query->where('is_default', true);
    }

    public function isSystemRecord(): bool
    {
        return (bool) ($this->is_system ?? false);
    }

    public function isDefaultScope(): bool
    {
        return (bool) ($this->is_default ?? false);
    }

    public function isAssignable(): bool
    {
        return true;
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->deleted_at === null;
    }

    public function clients(): BelongsToMany
    {
        return $this->belongsToMany(
            OAuthClient::class,
            'iam_oauth_client_scopes',
            'oauth_scope_id',
            'oauth_client_id'
        )->withTimestamps();
    }
}
