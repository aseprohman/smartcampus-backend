<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IamMfaChallenges extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'iam_mfa_challenges';

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'attempt_count' => 'integer',
            'max_attempts' => 'integer',
            'issued_at' => 'datetime',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'consumed_at' => 'datetime',
            'revoked_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(IamUsers::class, 'id_iam_users')->withTrashed();
    }

    public function mfaMethod(): BelongsTo
    {
        return $this->belongsTo(IamMfaMethods::class, 'id_iam_mfa_methods');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(OAuthClient::class, 'id_oauth_clients');
    }

    public function scopeForUser(Builder $query, string $userId): Builder
    {
        return $query->where('id_iam_users', (int) $userId);
    }

    public function scopeForMethod(Builder $query, string $mfaMethodId): Builder
    {
        return $query->where('id_iam_mfa_methods', (int) $mfaMethodId);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeUsed(Builder $query): Builder
    {
        return $query->whereNotNull('used_at');
    }

    public function scopeConsumed(Builder $query): Builder
    {
        return $query->whereNotNull('consumed_at');
    }

    public function scopeRevoked(Builder $query): Builder
    {
        return $query->whereNotNull('revoked_at');
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('expires_at', '<=', now());
    }
}
