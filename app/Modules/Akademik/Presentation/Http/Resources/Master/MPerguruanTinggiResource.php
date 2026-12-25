<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Master;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MPerguruanTinggiResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'kode' => $this->resource->kode,
            'nama_pt' => $this->resource->nama_pt,
            'nama_singkat' => $this->resource->nama_singkat,
            'id_feeder' => $this->resource->id_feeder,
            'label' => $this->resource->label,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
        ];
    }
}