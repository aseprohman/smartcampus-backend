<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Dosen;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class DosenMatkulResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_dosen' => $this->resource->id_dosen,
            'id_matkul' => $this->resource->id_matkul,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'dosen' => $this->resource->dosen,
            'matkul' => $this->resource->matkul,
        ];
    }
}