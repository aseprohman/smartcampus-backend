<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Penilaian;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Mahasiswa\Infrastructure\Eloquent\Profil\Mahasiswa;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswaMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkul;

class MahasiswaNilaiMatkul extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'mahasiswa_nilai_matkul';

    protected $fillable = ['id_mahasiswa', 'id_tahun_akademik', 'id_matkul', 'nilai', 'bobot', 'grade', 'is_lulus', 'is_publish', 'is_final', 'semester', 'id_krs_mahasiswa_matkul', 'is_upload', 'is_konversi', 'id_mahasiswa_konversi_nilai', 'is_transfer'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'is_lulus' => 'boolean',
            'is_publish' => 'boolean',
            'is_final' => 'boolean',
            'is_upload' => 'boolean',
            'is_konversi' => 'boolean',
            'is_transfer' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'id_mahasiswa', 'id');
    }

    public function krsMahasiswaMatkul(): BelongsTo
    {
        return $this->belongsTo(KrsMahasiswaMatkul::class, 'id_krs_mahasiswa_matkul', 'id');
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(MTahunAkademik::class, 'id_tahun_akademik', 'id');
    }

    public function matkul(): BelongsTo
    {
        return $this->belongsTo(MMatkul::class, 'id_matkul', 'id');
    }

    public function mahasiswaKonversiNilai(): BelongsTo
    {
        return $this->belongsTo(MahasiswaKonversiNilai::class, 'id_mahasiswa_konversi_nilai', 'id');
    }
}