<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class ObeAssesmentComponentResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_obe_rps' => $this->resource->id_obe_rps,
            'id_obe_metode_assesment' => $this->resource->id_obe_metode_assesment,
            'bobot_nilai_akhir' => $this->resource->bobot_nilai_akhir,
            'skor_maksimal' => $this->resource->skor_maksimal,
            'is_rubric_based' => $this->resource->is_rubric_based,
            'is_group_task' => $this->resource->is_group_task,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'obeMetodeAssesment' => $this->resource->obeMetodeAssesment,
            'obeRps' => $this->resource->obeRps,
        ];
    }
}