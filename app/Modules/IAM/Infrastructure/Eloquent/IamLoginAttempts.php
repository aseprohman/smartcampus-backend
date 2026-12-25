<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IamLoginAttempts extends Model
{
    use InteractsWithUuid;

    protected $table = 'iam_login_attempts';

    protected function casts(): array
    {
        return [
            'attempted_at' => 'datetime',
            'expires_at' => 'datetime',
            'locked_until_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(IamUsers::class, 'user_id')->withTrashed();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(OAuthClient::class, 'client_id');
    }

    public function scopeForUser(Builder $query, string $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeForIdentifier(Builder $query, string $identifier): Builder
    {
        return $query->where('identifier', $identifier);
    }

    public function scopeForEvent(Builder $query, string $eventType): Builder
    {
        return $query->where('event_type', $eventType);
    }

    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', 'failed');
    }

    public function scopeSucceeded(Builder $query): Builder
    {
        return $query->where('status', 'succeeded');
    }

    public function scopeLocked(Builder $query): Builder
    {
        return $query->whereNotNull('locked_until_at');
    }
}
