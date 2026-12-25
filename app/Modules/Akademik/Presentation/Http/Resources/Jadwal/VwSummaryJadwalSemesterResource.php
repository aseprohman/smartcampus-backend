<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Jadwal;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class VwSummaryJadwalSemesterResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_tahun_akademik' => $this->resource->id_tahun_akademik,
            'tahun_akademik' => $this->resource->tahun_akademik,
            'prodi' => $this->resource->prodi,
            'prodi_kelas' => $this->resource->prodi_kelas,
            'jumlah_rombel' => $this->resource->jumlah_rombel,
            'jumlah_kelas' => $this->resource->jumlah_kelas,
            'jumlah_matkul' => $this->resource->jumlah_matkul,
            'jumlah_sks' => $this->resource->jumlah_sks,
            'jumlah_dosen' => $this->resource->jumlah_dosen,

        ];
    }
}