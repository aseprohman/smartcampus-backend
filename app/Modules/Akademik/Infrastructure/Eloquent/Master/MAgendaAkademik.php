<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Master;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MAgendaAkademik extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'm_agenda_akademik';

    protected $fillable = ['agenda_akademik', 'keterangan', 'ordering', 'id_kategori_agenda', 'is_active', 'keycode'];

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

    public function kategoriAgenda(): BelongsTo
    {
        return $this->belongsTo(MKategoriAgenda::class, 'id_kategori_agenda', 'id');
    }
}