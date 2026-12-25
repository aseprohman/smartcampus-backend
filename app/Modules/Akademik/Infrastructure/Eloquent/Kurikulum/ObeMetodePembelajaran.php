<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;

class ObeMetodePembelajaran extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'obe_metode_pembelajaran';

    protected $fillable = ['metode', 'deskripsi'];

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
        ];
    }

}