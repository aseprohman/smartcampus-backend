<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'client_id',
    'family_id',
    'token_hash',
    'grant_type',
    'status',
    'scopes',
    'issued_at',
    'last_used_at',
    'used_at',
    'expires_at',
    'revoked_at',
    'correlation_id',
    'metadata',
])]
#[Hidden(['token_hash'])]
class IamOauthAccessTokens extends Model
{
    use InteractsWithUuid;

    // Legacy IAM read-model only. Passport oauth_access_tokens is the runtime source of truth.
    protected $table = 'iam_oauth_access_tokens';

    protected function casts(): array
    {
        return [
            'scopes' => 'array',
            'issued_at' => 'datetime',
            'last_used_at' => 'datetime',
            'used_at' => 'datetime',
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

    public function family(): BelongsTo
    {
        return $this->belongsTo(IamOauthTokenFamilies::class, 'family_id');
    }

    public function refreshTokens(): HasMany
    {
        return $this->hasMany(IamOauthRefreshTokens::class, 'access_token_id');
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
        return $query->where('expires_at', '>', now());
    }
}
