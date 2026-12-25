<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\KRS;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Modules\Mahasiswa\Infrastructure\Eloquent\Profil\Mahasiswa;
use App\Modules\Tenant\Infrastructure\Eloquent\Identitas\MProdi;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;

class KrsMahasiswa extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'krs_mahasiswa';

    protected $fillable = ['id_prodi', 'id_mahasiswa', 'id_tahun_akademik', 'is_approve', 'is_mbkm', 'keterangan', 'tgl_approve', 'status'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'is_approve' => 'boolean',
            'is_mbkm' => 'boolean',
            'tgl_approve' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'id_mahasiswa', 'id');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(MProdi::class, 'id_prodi', 'id');
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(MTahunAkademik::class, 'id_tahun_akademik', 'id');
    }

    public function krsMahasiswaMatkul(): HasMany
    {
        return $this->hasMany(KrsMahasiswaMatkul::class, 'id_krs_mahasiswa');
    }
}