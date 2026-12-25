<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Master;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Modules\Master\Infrastructure\Eloquent\MJenjangPendidikan;
use App\Modules\Akademik\Infrastructure\Eloquent\Mahasiswa\Mahasiswa;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversi;

class MProdiAll extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'm_prodi_all';

    protected $fillable = ['id_perguruan_tinggi', 'kode', 'prodi', 'status', 'id_jenjang_pendidikan', 'id_feeder'];

    protected $hidden = [];
    protected $appends = [
        'label',
    ];

    public function getLabelAttribute()
    {
        return $this->prodi;
    }

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function perguruanTinggi(): BelongsTo
    {
        return $this->belongsTo(MPerguruanTinggi::class, 'id_perguruan_tinggi', 'id');
    }

    public function jenjangPendidikan(): BelongsTo
    {
        return $this->belongsTo(MJenjangPendidikan::class, 'id_jenjang_pendidikan', 'id');
    }

    public function mahasiswa(): HasMany
    {
        return $this->hasMany(Mahasiswa::class, 'id_prodi_asal');
    }

    public function mahasiswaKonversi(): HasMany
    {
        return $this->hasMany(MahasiswaKonversi::class, 'id_prodi_all');
    }
}