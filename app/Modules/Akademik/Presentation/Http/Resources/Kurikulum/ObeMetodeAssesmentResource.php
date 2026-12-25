<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class ObeMetodeAssesmentResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'metode' => $this->resource->metode,
            'deskripsi' => $this->resource->deskripsi,
            'label' => $this->resource->label,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'is_lock' => $this->resource->is_lock,
        ];
    }
}