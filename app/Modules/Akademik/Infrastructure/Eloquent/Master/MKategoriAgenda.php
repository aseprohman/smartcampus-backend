<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Master;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MKategoriAgenda extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'm_kategori_agenda';

    protected $fillable = ['kategori_agenda', 'is_active'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function mAgendaAkademik(): HasMany
    {
        return $this->hasMany(MAgendaAkademik::class, 'id_kategori_agenda');
    }
}