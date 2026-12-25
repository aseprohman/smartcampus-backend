<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Modules\Tenant\Infrastructure\Eloquent\Identitas\MProdi;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenMengajar;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswaMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversiNilai;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaNilaiMatkul;

class MMatkul extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'm_matkul';

    protected $fillable = ['kode', 'nama_matkul_ind', 'singkatan_matkul_ind', 'nama_matkul_eng', 'singkatan_matkul_eng', 'sks_teori', 'sks_praktikum', 'sks_praktikum_lapangan', 'is_active', 'min_bobot', 'id_matkul_sifat', 'id_matkul_kelompok', 'id_kurikulum_jenis', 'info', 'sks_simulasi', 'min_ipk', 'jml_pertemuan', 'semester', 'ada_sap', 'ada_silabus', 'ada_bahan_ajar', 'ada_acara_praktek', 'ada_diktat', 'id_feeder', 'is_change', 'id_prodi', 'is_wajib', 'is_matkul_praktikum'];

    protected $hidden = [];
    protected $appends = [
        'label',
        'sks'
    ];

    public function getLabelAttribute()
    {
        return $this->kode . ' - ' . $this->nama_matkul_ind;
    }

    public function getSksAttribute()
    {
        return $this->sks_teori + $this->sks_praktikum + $this->sks_praktikum_lapangan + $this->sks_simulasi;
    }


    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'info' => 'array',
            'ada_sap' => 'boolean',
            'ada_silabus' => 'boolean',
            'ada_bahan_ajar' => 'boolean',
            'ada_acara_praktek' => 'boolean',
            'ada_diktat' => 'boolean',
            'is_change' => 'boolean',
            'is_matkul_praktikum' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function matkulSifat(): BelongsTo
    {
        return $this->belongsTo(MMatkulSifat::class, 'id_matkul_sifat', 'id');
    }

    public function matkulKelompok(): BelongsTo
    {
        return $this->belongsTo(MMatkulKelompok::class, 'id_matkul_kelompok', 'id');
    }

    public function kurikulumJenis(): BelongsTo
    {
        return $this->belongsTo(MKurikulumJenis::class, 'id_kurikulum_jenis', 'id');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(MProdi::class, 'id_prodi', 'id');
    }

    public function dosenMatkul(): HasMany
    {
        return $this->hasMany(DosenMatkul::class, 'id_matkul');
    }

    public function dosenMengajar(): HasMany
    {
        return $this->hasMany(DosenMengajar::class, 'id_matkul');
    }

    public function krsMahasiswaMatkul(): HasMany
    {
        return $this->hasMany(KrsMahasiswaMatkul::class, 'id_matkul');
    }

    public function mKurikulumMatkul(): HasMany
    {
        return $this->hasMany(MKurikulumMatkul::class, 'id_matkul');
    }

    public function mahasiswaKonversiNilai(): HasMany
    {
        return $this->hasMany(MahasiswaKonversiNilai::class, 'id_matkul');
    }

    public function mahasiswaNilaiMatkul(): HasMany
    {
        return $this->hasMany(MahasiswaNilaiMatkul::class, 'id_matkul');
    }
}
