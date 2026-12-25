<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Master;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MTahunAkademikResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'tahun_1' => $this->resource->tahun_1,
            'tahun_2' => $this->resource->tahun_2,
            'label' => $this->resource->label,
            'angkatan' => $this->resource->angkatan,
            'jenis' => $this->resource->jenis,
            'is_active' => $this->resource->is_active,
            'id_feeder' => $this->resource->id_feeder,
            'start_date' => $this->resource->start_date,
            'end_date' => $this->resource->end_date,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            
        ];
    }
}