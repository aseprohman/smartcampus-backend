<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;

class MMatkulSifat extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'm_matkul_sifat';

    protected $fillable = ['sifat', 'id_feeder'];

    protected $hidden = [];
    protected $appends = [
        'label',
    ];

    public function getLabelAttribute()
    {
        return $this->sifat;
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