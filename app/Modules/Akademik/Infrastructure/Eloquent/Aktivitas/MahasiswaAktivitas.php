<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversi;
use App\Modules\Tenant\Infrastructure\Eloquent\Identitas\MProdi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MahasiswaAktivitas extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'mahasiswa_aktivitas';

    protected $fillable = ['is_flagship', 'is_kelompok', 'id_jenis_aktivitas', 'id_prodi', 'id_tahun_akademik', 'judul', 'keterangan', 'lokasi', 'sk_tugas', 'tanggal_sk_tugas', 'tanggal_mulai', 'tanggal_selesai', 'id_feeder', 'is_approved', 'status', 'datas', 'is_mbkm', 'jenis_anggota', 'is_upload'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'is_flagship' => 'boolean',
            'is_kelompok' => 'boolean',
            'tanggal_sk_tugas' => 'date',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'is_approved' => 'boolean',
            'datas' => 'array',
            'is_mbkm' => 'boolean',
            'is_upload' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function jenisAktivitas(): BelongsTo
    {
        return $this->belongsTo(MJenisAktivitas::class, 'id_jenis_aktivitas', 'id');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(MProdi::class, 'id_prodi', 'id');
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(MTahunAkademik::class, 'id_tahun_akademik', 'id');
    }

    public function mahasiswaAktivitasPembimbing(): HasMany
    {
        return $this->hasMany(MahasiswaAktivitasPembimbing::class, 'id_mahasiswa_aktivitas');
    }

    public function mahasiswaAktivitasPersonel(): HasMany
    {
        return $this->hasMany(MahasiswaAktivitasPersonel::class, 'id_mahasiswa_aktivitas');
    }

    public function mahasiswaAktivitasLaporan(): HasMany
    {
        return $this->hasMany(MahasiswaAktivitasLaporan::class, 'id_mahasiswa_aktivitas');
    }

    public function mahasiswaKonversi(): HasMany
    {
        return $this->hasMany(MahasiswaKonversi::class, 'id_mahasiswa_aktivitas');
    }
}
