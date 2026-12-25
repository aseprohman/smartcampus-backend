<?php

// Generated baseline; customized by backend-builder. Reconcile before regeneration.

namespace App\Modules\Akademik\Presentation\Http\Resources\Master;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MNilaiBobotResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'nilai_min' => $this->resource->nilai_min,
            'nilai_max' => $this->resource->nilai_max,
            'bobot' => $this->resource->bobot,
            'grade' => $this->resource->grade,
            'predikat_ind' => $this->resource->predikat_ind,
            'predikat_eng' => $this->resource->predikat_eng,
            'is_lulus' => $this->resource->is_lulus,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'tgl_mulai' => $this->resource->tgl_mulai,
            'tgl_akhir' => $this->resource->tgl_akhir,
            'id_prodi' => $this->resource->id_prodi,
            'prodi_label' => $this->resource->prodi?->label
                ?? $this->resource->prodi?->prodi,
            'id_feeder' => $this->resource->id_feeder,
            'is_upload' => $this->resource->is_upload,
        ];
    }
}
