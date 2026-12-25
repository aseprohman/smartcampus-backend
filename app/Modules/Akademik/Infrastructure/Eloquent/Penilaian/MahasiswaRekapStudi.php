<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Penilaian;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Master\Infrastructure\Eloquent\MStatusMahasiswa;
use App\Modules\Akademik\Infrastructure\Eloquent\Mahasiswa\Mahasiswa;
use App\Modules\Master\Infrastructure\Eloquent\MJenisPembiayaan;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;

class MahasiswaRekapStudi extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'mahasiswa_rekap_studi';

    protected $fillable = ['id_mahasiswa', 'id_tahun_akademik', 'semester_ke', 'nilai_ip', 'jml_matkul', 'jml_sks', 'nilai_ipk', 'jml_sks_kumulatif', 'id_status_mahasiswa', 'biaya_kuliah', 'jml_matkul_konversi', 'jml_sks_konversi', 'id_jenis_pembiayaan', 'is_upload', 'ip_transfer', 'ipk_transfer', 'sks_transfer', 'sks_tempuh_transfer', 'matkul_transfer'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'is_upload' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function statusMahasiswa(): BelongsTo
    {
        return $this->belongsTo(MStatusMahasiswa::class, 'id_status_mahasiswa', 'id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'id_mahasiswa', 'id');
    }

    public function jenisPembiayaan(): BelongsTo
    {
        return $this->belongsTo(MJenisPembiayaan::class, 'id_jenis_pembiayaan', 'id');
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(MTahunAkademik::class, 'id_tahun_akademik', 'id');
    }
}