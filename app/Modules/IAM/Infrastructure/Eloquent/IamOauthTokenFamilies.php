<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'client_id',
    'grant_type',
    'status',
    'device_name',
    'device_id',
    'ip_address',
    'user_agent',
    'last_used_at',
    'expires_at',
    'revoked_at',
    'correlation_id',
    'metadata',
])]
class IamOauthTokenFamilies extends Model
{
    use InteractsWithUuid;

    // Legacy IAM metadata only. Runtime revoke/refresh state must live in Passport oauth_* tables.
    protected $table = 'iam_oauth_token_families';

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(IamUsers::class);
    }

    public function oauthClient(): BelongsTo
    {
        return $this->belongsTo(OAuthClient::class, 'client_id');
    }

    public function accessTokens(): HasMany
    {
        return $this->hasMany(IamOauthAccessTokens::class, 'family_id');
    }

    public function refreshTokens(): HasMany
    {
        return $this->hasMany(IamOauthRefreshTokens::class, 'family_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeNotRevoked(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }

    public function scopeNotExpired(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }
}
