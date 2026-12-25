<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class VwMatrixCplProfilResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_kurikulum' => $this->resource->id_kurikulum,
            'id_obe_cpl' => $this->resource->id_obe_cpl,
            'kode_cpl' => $this->resource->kode_cpl,
            'deskripsi_cpl' => $this->resource->deskripsi_cpl,
            'profil_lulusan' => $this->resource->profil_lulusan,

        ];
    }
}