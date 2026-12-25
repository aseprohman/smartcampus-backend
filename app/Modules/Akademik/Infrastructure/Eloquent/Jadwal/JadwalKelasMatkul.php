<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Jadwal;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\ProgramKuliah;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkul;
use App\Modules\Master\Infrastructure\Eloquent\MHari;
use App\Modules\Sarpras\Infrastructure\Eloquent\Master\MRuangan;
use App\Modules\Tenant\Infrastructure\Eloquent\Identitas\MProdi;
use App\Modules\Tenant\Infrastructure\Eloquent\Identitas\MProdiKelas;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenMengajar;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswaMatkul;

class JadwalKelasMatkul extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'jadwal_kelas_matkul';

    protected $fillable = ['id_program_kuliah', 'id_prodi', 'id_prodi_kelas', 'id_tahun_akademik', 'id_matkul', 'kelas', 'id_hari', 'id_ruangan', 'sks', 'jam_start', 'jam_end', 'tgl_mulai', 'jml_pertemuan', 'jml_pengajar', 'codegen', 'is_final', 'is_dateplan', 'css_class', 'id_dosen', 'id_feeder', 'is_validasi', 'is_online', 'tgl_akhir', 'tgl_tutup', 'kapasitas'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'tgl_mulai' => 'date',
            'is_final' => 'boolean',
            'is_dateplan' => 'boolean',
            'is_validasi' => 'boolean',
            'is_online' => 'boolean',
            'tgl_akhir' => 'date',
            'tgl_tutup' => 'date',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function programKuliah(): BelongsTo
    {
        return $this->belongsTo(ProgramKuliah::class, 'id_program_kuliah', 'id');
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(MTahunAkademik::class, 'id_tahun_akademik', 'id');
    }

    public function matkul(): BelongsTo
    {
        return $this->belongsTo(MMatkul::class, 'id_matkul', 'id');
    }

    public function hari(): BelongsTo
    {
        return $this->belongsTo(MHari::class, 'id_hari', 'id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(MRuangan::class, 'id_ruangan', 'id');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(MProdi::class, 'id_prodi', 'id');
    }

    public function prodiKelas(): BelongsTo
    {
        return $this->belongsTo(MProdiKelas::class, 'id_prodi_kelas', 'id');
    }

    public function dosenMengajar(): HasMany
    {
        return $this->hasMany(DosenMengajar::class, 'id_jadwal_kelas_matkul');
    }

    public function jadwalKelasDosen(): HasMany
    {
        return $this->hasMany(JadwalKelasDosen::class, 'id_jadwal_kelas_matkul');
    }

    public function krsMahasiswaMatkul(): HasMany
    {
        return $this->hasMany(KrsMahasiswaMatkul::class, 'id_jadwal_kelas_matkul');
    }
}