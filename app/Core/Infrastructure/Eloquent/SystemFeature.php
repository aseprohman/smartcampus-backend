<?php

namespace App\Core\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class SystemFeature extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'system_features';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'description' => 'array',
            'is_system' => 'boolean',
            'is_active' => 'boolean',
            'active_until' => 'datetime',
            'deactivate_from' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(SystemModule::class, 'id_system_modules');
    }
}
