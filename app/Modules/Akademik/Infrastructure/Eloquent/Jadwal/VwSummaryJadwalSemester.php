<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Jadwal;

use Illuminate\Database\Eloquent\Model;

final class VwSummaryJadwalSemester extends Model
{
    protected $table = 'vw_summary_jadwal_semester';

    public $timestamps = false;
    protected $guarded = [];

    protected $casts = [
        'id_tahun_akademik' => 'integer',
        'jumlah_rombel' => 'integer',
        'jumlah_kelas' => 'integer',
        'jumlah_matkul' => 'integer',
        'jumlah_sks' => 'integer',
        'jumlah_dosen' => 'integer',
    ];
}