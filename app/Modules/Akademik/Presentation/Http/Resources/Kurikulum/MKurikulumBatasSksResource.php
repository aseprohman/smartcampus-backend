<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MKurikulumBatasSksResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_kurikulum' => $this->resource->id_kurikulum,
            'ipk_start' => $this->resource->ipk_start,
            'ipk_end' => $this->resource->ipk_end,
            'jml_sks' => $this->resource->jml_sks,
            'keterangan' => $this->resource->keterangan,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'kurikulum' => $this->resource->kurikulum,
        ];
    }
}