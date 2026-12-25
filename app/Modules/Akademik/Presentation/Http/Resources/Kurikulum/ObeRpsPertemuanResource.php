<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class ObeRpsPertemuanResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_obe_rps' => $this->resource->id_obe_rps,
            'minggu_ke' => $this->resource->minggu_ke,
            'materi' => $this->resource->materi,
            'metode' => $this->resource->metode,
            'aktivitas' => $this->resource->aktivitas,
            'estimasi_waktu' => $this->resource->estimasi_waktu,
            'is_assesment' => $this->resource->is_assesment,
            'id_obe_metode_assesment' => $this->resource->id_obe_metode_assesment,
            'is_group_based' => $this->resource->is_group_based,
            'is_rubric_based' => $this->resource->is_rubric_based,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'obeMetodeAssesment' => $this->resource->obeMetodeAssesment,
            'obeRps' => $this->resource->obeRps,
            'obeRpsPertemuanCpmk' => $this->resource->obeRpsPertemuanCpmk            
        ];
    }
}