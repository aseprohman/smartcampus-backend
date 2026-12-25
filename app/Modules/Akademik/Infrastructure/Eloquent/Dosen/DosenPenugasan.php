<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Dosen;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\HR\Infrastructure\Eloquent\Profil\DosenStaff;
use App\Modules\HR\Infrastructure\Eloquent\Master\MIkatanKerja;

class DosenPenugasan extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'dosen_penugasan';

    protected $fillable = ['id_dosen', 'nomor', 'tanggal', 'tanggal_mulai', 'tahun', 'tgl_create', 'tgl_ptk_keluar', 'id_stat_pegawai', 'id_jns_keluar', 'id_ikatan_kerja', 'id_registrasi_dosen', 'id_prodi'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tanggal_mulai' => 'date',
            'tgl_create' => 'date',
            'tgl_ptk_keluar' => 'date',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(DosenStaff::class, 'id_dosen', 'id');
    }

    public function ikatanKerja(): BelongsTo
    {
        return $this->belongsTo(MIkatanKerja::class, 'id_ikatan_kerja', 'id');
    }
}