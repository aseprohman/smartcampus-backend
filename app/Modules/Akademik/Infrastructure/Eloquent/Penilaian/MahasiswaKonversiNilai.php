<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Penilaian;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;

class MahasiswaKonversiNilai extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'mahasiswa_konversi_nilai';

    protected $fillable = ['id_mahasiswa_konversi', 'kode_mk_asal', 'mk_asal', 'sks_asal', 'nilai_asal', 'id_matkul', 'nilai', 'grade', 'sks', 'nilai_huruf_asal', 'id_feeder', 'id_transfer', 'id_konversi_aktivitas', 'id_anggota', 'is_kampus_merdeka', 'id_tahun_akademik', 'is_upload', 'nilai_angka', 'is_copy'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'is_kampus_merdeka' => 'boolean',
            'is_upload' => 'boolean',
            'is_copy' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function mahasiswaKonversi(): BelongsTo
    {
        return $this->belongsTo(MahasiswaKonversi::class, 'id_mahasiswa_konversi', 'id');
    }

    public function matkul(): BelongsTo
    {
        return $this->belongsTo(MMatkul::class, 'id_matkul', 'id');
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(MTahunAkademik::class, 'id_tahun_akademik', 'id');
    }

    public function mahasiswaNilaiMatkul(): HasMany
    {
        return $this->hasMany(MahasiswaNilaiMatkul::class, 'id_mahasiswa_konversi_nilai');
    }
}