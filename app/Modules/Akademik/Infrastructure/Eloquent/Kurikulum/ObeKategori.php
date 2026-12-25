<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ObeKategori extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'obe_kategori';

    protected $fillable = ['kode', 'kategori'];

    protected $hidden = [];
    protected $appends = [
        'label',
    ];

    public function getLabelAttribute()
    {
        return $this->kategori;
    }

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function obeCpl(): HasMany
    {
        return $this->hasMany(ObeCpl::class, 'id_obe_kategori');
    }
}