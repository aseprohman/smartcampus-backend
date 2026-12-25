<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class ObeSubCpmkResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_obe_cpmk_cpl' => $this->resource->id_obe_cpmk_cpl,
            'kode' => $this->resource->kode,
            'deskripsi' => $this->resource->deskripsi,
            'indikator' => $this->resource->indikator,
            'bobot_cpmk' => $this->resource->bobot_cpmk,
            'is_active' => $this->resource->is_active,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'obeCpmkCpl' => $this->whenLoaded('obeCpmkCpl'),
        ];
    }
}
