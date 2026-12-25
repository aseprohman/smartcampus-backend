<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class VwKurikulumObeResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'kurikulum' => $this->resource->kurikulum,
            'id_prodi' => $this->resource->id_prodi,
            'prodi' => $this->resource->prodi,
            'profil_lulusan' => $this->resource->profil_lulusan,
            'cpl' => $this->resource->cpl,
            'cpmk' => $this->resource->cpmk,
            'subcpmk' => $this->resource->subcpmk,
            'mk' => $this->resource->mk,
            'total_sks' => $this->resource->total_sks,
        ];
    }
}
