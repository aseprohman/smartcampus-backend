<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\KRS;

use Illuminate\Database\Eloquent\Model;

final class VwMonitoringKrsMahasiswaAktif extends Model
{
    protected $table = 'vw_monitoring_krs_mahasiswa_aktif';

    protected $primaryKey = 'id_mahasiswa';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'id_mahasiswa' => 'integer',
        'id_prodi' => 'integer',
        'id_prodi_kelas' => 'integer',
        'id_periode_masuk' => 'integer',
        'tahun_angkatan' => 'integer',
        'id_status_mahasiswa' => 'integer',
        'id_tahun_akademik' => 'integer',
        'semester_ke' => 'integer',
        'id_krs_mahasiswa' => 'integer',
        'is_approve' => 'boolean',
        'is_mbkm' => 'boolean',
        'tgl_approve' => 'datetime',
        'sudah_ikut_krs_semester_aktif' => 'boolean',
        'tidak_ikut_krs_semester_aktif' => 'boolean',
        'jumlah_tidak_ikut_krs' => 'integer',
    ];
}
