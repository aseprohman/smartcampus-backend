<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class IamPasswordPolicies extends Model
{
    use InteractsWithIntegerKey;
    use SoftDeletes;

    protected $table = 'iam_password_policies';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'min_length' => 'integer',
            'max_length' => 'integer',
            'require_uppercase' => 'boolean',
            'require_lowercase' => 'boolean',
            'require_numbers' => 'boolean',
            'require_symbols' => 'boolean',
            'password_history_count' => 'integer',
            'min_age_days' => 'integer',
            'max_age_days' => 'integer',
            'lockout_attempts' => 'integer',
            'lockout_duration_minutes' => 'integer',
            'is_default' => 'boolean',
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

    public function scopeDefault(Builder $query): Builder
    {
        return $query->where('is_default', true);
    }

    public function isDefaultPolicy(): bool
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

    public function users(): HasMany
    {
        return $this->hasMany(IamUsers::class, 'id_iam_password_policies');
    }
}
