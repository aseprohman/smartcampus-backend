<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MKurikulumResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_prodi' => $this->resource->id_prodi,
            'kurikulum' => $this->resource->kurikulum,
            'tahun' => $this->resource->tahun,
            'studi_ideal' => $this->resource->studi_ideal,
            'studi_max' => $this->resource->studi_max,
            'info' => $this->resource->info,
            'is_active' => $this->resource->is_active,
            'sks_wajib' => $this->resource->sks_wajib,
            'sks_pilihan' => $this->resource->sks_pilihan,
            'sks_lulus' => $this->resource->sks_lulus,
            'id_feeder' => $this->resource->id_feeder,
            'label' => $this->resource->label,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'mulai_berlaku' => $this->resource->mulai_berlaku,
            'prodi' => $this->resource->prodi,
        ];
    }
}