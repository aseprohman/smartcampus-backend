<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class VwSummaryProfilLulusanResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_obe_profil_lulusan' => $this->resource->id_obe_profil_lulusan,
            'id_kurikulum' => $this->resource->id_kurikulum,
            'kode_profil_lulusan' => $this->resource->kode_profil_lulusan,
            'profil_lulusan' => $this->resource->profil_lulusan,
            'deskripsi' => $this->resource->deskripsi,
            'is_active' => $this->resource->is_active,
            'jumlah_cpl' => $this->resource->jumlah_cpl,
            'jumlah_mata_kuliah' => $this->resource->jumlah_mata_kuliah,
            'jumlah_sks' => $this->resource->jumlah_sks,
            'jumlah_cpmk' => $this->resource->jumlah_cpmk,
            'jumlah_sub_cpmk' => $this->resource->jumlah_sub_cpmk,

        ];
    }
}