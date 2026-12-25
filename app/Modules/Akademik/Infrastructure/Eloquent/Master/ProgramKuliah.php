<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Master;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Modules\Tenant\Infrastructure\Eloquent\Identitas\MProdi;
use App\Modules\Tenant\Infrastructure\Eloquent\Identitas\MProdiKelas;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulum;
use App\Modules\Akademik\Infrastructure\Eloquent\Mahasiswa\Mahasiswa;
use App\Modules\Keuangan\Infrastructure\Eloquent\Tagihan\MahasiswaAccount;
use App\Modules\Akademik\Infrastructure\Eloquent\Mahasiswa\MahasiswaKelas;
use App\Modules\PMB\Infrastructure\Eloquent\Register\PmbCalon;
use App\Modules\Keuangan\Infrastructure\Eloquent\Tagihan\ProgramKuliahBiaya;

class ProgramKuliah extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'program_kuliah';

    protected $fillable = ['id_prodi', 'id_tahun_akademik', 'is_active', 'quotas', 'info', 'id_prodi_kelas', 'id_kurikulum', 'target_mahasiswa', 'jml_ikut_seleksi', 'jml_lulus_seleksi', 'jml_daftar_ulang', 'jml_mundur', 'jml_mgu_pertemuan', 'tgl_awal', 'tgl_akhir'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'info' => 'array',
            'tgl_awal' => 'date',
            'tgl_akhir' => 'date',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(MProdi::class, 'id_prodi', 'id');
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(MTahunAkademik::class, 'id_tahun_akademik', 'id');
    }

    public function prodiKelas(): BelongsTo
    {
        return $this->belongsTo(MProdiKelas::class, 'id_prodi_kelas', 'id');
    }

    public function kurikulum(): BelongsTo
    {
        return $this->belongsTo(MKurikulum::class, 'id_kurikulum', 'id');
    }

    public function mahasiswa(): HasMany
    {
        return $this->hasMany(Mahasiswa::class, 'id_program_kuliah');
    }

    public function mahasiswaAccount(): HasMany
    {
        return $this->hasMany(MahasiswaAccount::class, 'id_program_kuliah');
    }

    public function mahasiswaKelas(): HasMany
    {
        return $this->hasMany(MahasiswaKelas::class, 'id_program_kuliah');
    }

    public function pmbCalon(): HasMany
    {
        return $this->hasMany(PmbCalon::class, 'id_program_kuliah');
    }

    public function programKuliahBiaya(): HasMany
    {
        return $this->hasMany(ProgramKuliahBiaya::class, 'id_program_kuliah');
    }
}