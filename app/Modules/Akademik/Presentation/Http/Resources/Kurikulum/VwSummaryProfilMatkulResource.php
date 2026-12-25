<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class VwSummaryProfilMatkulResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_profil_lulusan' => $this->resource->id_profil_lulusan,
            'id_kurikulum' => $this->resource->id_kurikulum,
            'kode_profil_lulusan' => $this->resource->kode_profil_lulusan,
            'profil_lulusan' => $this->resource->profil_lulusan,
            'semester' => $this->resource->semester,
            'id_kurikulum_matkul' => $this->resource->id_kurikulum_matkul,
            'id_matkul' => $this->resource->id_matkul,
            'kode_matkul' => $this->resource->kode_matkul,
            'nama_matkul' => $this->resource->nama_matkul,
            'sks' => $this->resource->sks,
            'jumlah_cpl' => $this->resource->jumlah_cpl,
            'kode_cpl' => $this->resource->kode_cpl,

        ];
    }
}