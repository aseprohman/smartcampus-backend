<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class VwKurikulumSummarySemesterResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_kurikulum' => $this->resource->id_kurikulum,
            'kurikulum' => $this->resource->kurikulum,
            'id_prodi' => $this->resource->id_prodi,
            'prodi' => $this->resource->prodi,
            'semester' => $this->resource->semester,
            'jumlah_matkul' => $this->resource->jumlah_matkul,
            'total_sks' => $this->resource->total_sks,
            'total_sks_teori' => $this->resource->total_sks_teori,
            'total_sks_praktikum' => $this->resource->total_sks_praktikum,
            'total_sks_praktikum_lapangan' => $this->resource->total_sks_praktikum_lapangan,
            'total_sks_simulasi' => $this->resource->total_sks_simulasi,

        ];
    }
}