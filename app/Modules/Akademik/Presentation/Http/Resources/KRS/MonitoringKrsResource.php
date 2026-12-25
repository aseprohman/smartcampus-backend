<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\KRS;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MonitoringKrsResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            ...$this->resource->only([
                'id_mahasiswa', 'nim', 'nama', 'id_prodi', 'kode_prodi', 'prodi',
                'id_prodi_kelas', 'prodi_kelas', 'id_periode_masuk', 'tahun_angkatan',
                'angkatan', 'id_status_mahasiswa', 'status_mahasiswa', 'id_tahun_akademik',
                'tahun_akademik', 'semester_ke', 'id_krs_mahasiswa', 'is_approve', 'is_mbkm',
                'tgl_approve', 'sudah_ikut_krs_semester_aktif',
                'tidak_ikut_krs_semester_aktif', 'jumlah_tidak_ikut_krs',
            ]),
            'status_krs' => $this->resource->status_krs ?? 'tidak_krs',
        ];
    }
}
