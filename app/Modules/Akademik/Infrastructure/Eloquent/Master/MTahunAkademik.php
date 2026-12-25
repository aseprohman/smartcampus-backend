<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Master;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Modules\Keuangan\Infrastructure\Eloquent\Beasiswa\BeasiswaPenerima;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenMengajar;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswa;
use App\Modules\Akademik\Infrastructure\Eloquent\Mahasiswa\Mahasiswa;
use App\Modules\Keuangan\Infrastructure\Eloquent\Tagihan\MahasiswaAccount;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitas;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversiNilai;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaNilaiMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaRekapStudi;
use App\Modules\PMB\Infrastructure\Eloquent\Register\PmbCalon;
use App\Modules\PMB\Infrastructure\Eloquent\Seting\PmbJadwalGelombang;
use App\Modules\Keuangan\Infrastructure\Eloquent\Tagihan\ProgramKuliahBiaya;

class MTahunAkademik extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'm_tahun_akademik';

    protected $fillable = ['tahun_1', 'tahun_2', 'jenis', 'is_active', 'id_feeder', 'start_date', 'end_date'];

    protected $hidden = [];
    protected $appends = [
        'label',
        'angkatan'
    ];

    public function getLabelAttribute()
    {
        return $this->tahun_1 . '/' . $this->tahun_2 . ' ' . $this->jenis;
    }

    public function getAngkatanAttribute()
    {
        return $this->tahun_1 . '/' . $this->tahun_2;
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function beasiswaPenerima(): HasMany
    {
        return $this->hasMany(BeasiswaPenerima::class, 'id_tahun_akademik');
    }

    public function dosenMengajar(): HasMany
    {
        return $this->hasMany(DosenMengajar::class, 'id_tahun_akademik');
    }

    public function krsMahasiswa(): HasMany
    {
        return $this->hasMany(KrsMahasiswa::class, 'id_tahun_akademik');
    }

    public function mahasiswa(): HasMany
    {
        return $this->hasMany(Mahasiswa::class, 'id_periode_keluar');
    }

    public function mahasiswaByPeriodeMasuk(): HasMany
    {
        return $this->hasMany(Mahasiswa::class, 'id_periode_masuk');
    }

    public function mahasiswaAccount(): HasMany
    {
        return $this->hasMany(MahasiswaAccount::class, 'id_periode_masuk');
    }

    public function mahasiswaAktivitas(): HasMany
    {
        return $this->hasMany(MahasiswaAktivitas::class, 'id_tahun_akademik');
    }

    public function mahasiswaKonversiNilai(): HasMany
    {
        return $this->hasMany(MahasiswaKonversiNilai::class, 'id_tahun_akademik');
    }

    public function mahasiswaNilaiMatkul(): HasMany
    {
        return $this->hasMany(MahasiswaNilaiMatkul::class, 'id_tahun_akademik');
    }

    public function mahasiswaRekapStudi(): HasMany
    {
        return $this->hasMany(MahasiswaRekapStudi::class, 'id_tahun_akademik');
    }

    public function pmbCalon(): HasMany
    {
        return $this->hasMany(PmbCalon::class, 'id_periode_masuk');
    }

    public function pmbJadwalGelombang(): HasMany
    {
        return $this->hasMany(PmbJadwalGelombang::class, 'id_tahun_akademik');
    }

    public function programKuliah(): HasMany
    {
        return $this->hasMany(ProgramKuliah::class, 'id_tahun_akademik');
    }

    public function programKuliahBiaya(): HasMany
    {
        return $this->hasMany(ProgramKuliahBiaya::class, 'id_tahun_akademik');
    }
}