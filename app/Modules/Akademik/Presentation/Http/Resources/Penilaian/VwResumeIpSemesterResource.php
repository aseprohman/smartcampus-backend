<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Penilaian;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class VwResumeIpSemesterResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_mahasiswa' => $this->resource->id_mahasiswa,
            'nim' => $this->resource->nim,
            'nama' => $this->resource->nama,
            'id_prodi' => $this->resource->id_prodi,
            'kode_prodi' => $this->resource->kode_prodi,
            'prodi' => $this->resource->prodi,
            'id_prodi_kelas' => $this->resource->id_prodi_kelas,
            'prodi_kelas' => $this->resource->prodi_kelas,
            'id_periode_masuk' => $this->resource->id_periode_masuk,
            'tahun_angkatan' => $this->resource->tahun_angkatan,
            'angkatan' => $this->resource->angkatan,
            'id_tahun_akademik' => $this->resource->id_tahun_akademik,
            'tahun_akademik' => $this->resource->tahun_akademik,
            'semester_ke' => $this->resource->semester_ke,
            'jumlah_matkul' => $this->resource->jumlah_matkul,
            'jumlah_sks' => $this->resource->jumlah_sks,
            'total_mutu' => $this->resource->total_mutu,
            'ip_semester' => $this->resource->ip_semester,

        ];
    }
}