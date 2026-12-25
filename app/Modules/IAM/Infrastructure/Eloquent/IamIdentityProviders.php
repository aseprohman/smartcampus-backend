<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class IamIdentityProviders extends Model
{
    use InteractsWithIntegerKey;
    use SoftDeletes;

    protected $table = 'iam_identity_providers';

    protected $guarded = [];

    protected $hidden = [
        'client_secret_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'scopes' => 'array',
            'attribute_mapping' => 'array',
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

    public function isAssignable(): bool
    {
        return true;
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->deleted_at === null;
    }

    public function linkedIdentities(): HasMany
    {
        return $this->hasMany(IamLinkedIdentities::class, 'id_iam_identity_providers');
    }
}
