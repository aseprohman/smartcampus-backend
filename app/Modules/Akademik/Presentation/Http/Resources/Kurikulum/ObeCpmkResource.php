<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class ObeCpmkResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_kurikulum_matkul' => $this->resource->id_kurikulum_matkul,
            'kode' => $this->resource->kode,
            'deskripsi' => $this->resource->deskripsi,
            'indikator' => $this->resource->indikator,
            'bobot_cpl' => $this->resource->bobot_cpl,
            'urutan' => $this->resource->urutan,
            'is_active' => $this->resource->is_active,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'kurikulumMatkul' => $this->resource->kurikulumMatkul,
        ];
    }
}
