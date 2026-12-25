<?php

namespace App\Core\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class SystemModule extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'system_modules';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_active' => 'boolean',
            'active_until' => 'datetime',
            'deactivate_from' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function features(): HasMany
    {
        return $this->hasMany(SystemFeature::class, 'id_system_modules');
    }
}
