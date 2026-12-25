<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class ObeRpsPertemuanCpmkResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_obe_rps_pertemuan' => $this->resource->id_obe_rps_pertemuan,
            'id_obe_cpmk_cpl' => $this->resource->id_obe_cpmk_cpl,
            'id_obe_sub_cpmk' => $this->resource->id_obe_sub_cpmk,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'obeCpmkCpl' => $this->resource->obeCpmkCpl,
            'obeRpsPertemuan' => $this->resource->obeRpsPertemuan,
            'obeSubCpmk' => $this->resource->obeSubCpmk,
        ];
    }
}