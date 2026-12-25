<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IamSessions extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'iam_sessions';

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'last_activity_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(IamUsers::class, 'id_iam_users')->withTrashed();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(OAuthClient::class, 'id_oauth_clients');
    }

    public function scopeForUser(Builder $query, string $userId): Builder
    {
        return $query->where('id_iam_users', (int) $userId);
    }

    public function scopeForClient(Builder $query, string $clientId): Builder
    {
        return $query->where('id_oauth_clients', $clientId);
    }

    public function scopeForGuard(Builder $query, string $guard): Builder
    {
        return $query->where('guard', $guard);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active')->whereNull('revoked_at');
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
