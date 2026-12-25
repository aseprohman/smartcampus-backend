<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MKurikulumMatkulResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_kurikulum' => $this->resource->id_kurikulum,
            'id_matkul' => $this->resource->id_matkul,
            'semester' => $this->resource->semester,
            'info' => $this->resource->info,
            'is_upload' => $this->resource->is_upload,
            'label' => $this->resource->label,
            'pengajar' => $this->resource->pengajar,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'kurikulum' => $this->resource->kurikulum,
            'matkul' => $this->resource->matkul,
        ];
    }
}
