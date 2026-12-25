<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Penilaian;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Modules\Mahasiswa\Infrastructure\Eloquent\Profil\Mahasiswa;

class StudiTranskrip extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'studi_transkrip';

    protected $fillable = ['id_mahasiswa', 'nomor_ijasah', 'nomor_transkrip', 'tgl_lulus', 'total_sks', 'ipk', 'judul_ind', 'judul_en', 'kota', 'tanggal', 'ketua_baak', 'nidn_baak', 'is_final', 'jalur', 'bimbingan_awal', 'bimbingan_akhir', 'keterangan', 'skhun', 'no_peserta_ujian', 'sert_prof', 'a_pindah_mhs_asing', 'id_pt_asal', 'id_prodi_asal', 'bidang_mayor', 'bidang_minor', 'no_sertifikat_profesi'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'tgl_lulus' => 'date',
            'tanggal' => 'date',
            'is_final' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
            'bimbingan_awal' => 'date',
            'bimbingan_akhir' => 'date',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'id_mahasiswa', 'id');
    }

    public function studiTranskripNilai(): HasMany
    {
        return $this->hasMany(StudiTranskripNilai::class, 'id_studi_transkrip');
    }
}