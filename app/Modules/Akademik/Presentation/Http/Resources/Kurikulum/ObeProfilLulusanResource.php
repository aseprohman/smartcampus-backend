<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class ObeProfilLulusanResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_kurikulum' => $this->resource->id_kurikulum,
            'kode' => $this->resource->kode,
            'profil_lulusan' => $this->resource->profil_lulusan,
            'deskripsi' => $this->resource->deskripsi,
            'is_active' => $this->resource->is_active,
            'label' => $this->resource->label,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'kurikulum' => $this->resource->kurikulum,
        ];
    }
}