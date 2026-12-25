<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;

class ObeMetodeAssesment extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'obe_metode_assesment';

    protected $fillable = ['metode', 'deskripsi', 'is_lock'];

    protected $hidden = [];
    protected $appends = [
        'label',
    ];

    public function getLabelAttribute()
    {
        return $this->metode;
    }

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
            'is_lock' => 'boolean',
        ];
    }

}