<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Aktivitas;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MJenisAktivitasResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'jenis_aktivitas' => $this->resource->jenis_aktivitas,
            'kampus_merdeka' => $this->resource->kampus_merdeka,
            'id_feeder' => $this->resource->id_feeder,
            'is_mbkm' => $this->resource->is_mbkm,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
        ];
    }
}
