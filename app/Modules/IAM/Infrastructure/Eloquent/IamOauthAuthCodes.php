<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'client_id',
    'token_hash',
    'status',
    'redirect_uri',
    'scopes',
    'pkce_code_challenge',
    'pkce_code_challenge_method',
    'issued_at',
    'expires_at',
    'used_at',
    'revoked_at',
    'correlation_id',
    'metadata',
])]
#[Hidden(['token_hash'])]
class IamOauthAuthCodes extends Model
{
    use InteractsWithUuid;

    // Legacy IAM read-model only. Passport oauth_auth_codes is the runtime source of truth.
    protected $table = 'iam_oauth_auth_codes';

    protected function casts(): array
    {
        return [
            'scopes' => 'array',
            'issued_at' => 'datetime',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'pending');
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
