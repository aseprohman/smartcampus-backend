<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class ObeCplResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_kurikulum' => $this->resource->id_kurikulum,
            'kode' => $this->resource->kode,
            'id_obe_kategori' => $this->resource->id_obe_kategori,
            'deskripsi' => $this->resource->deskripsi,
            'level_kkni' => $this->resource->level_kkni,
            'taksonomi' => $this->resource->taksonomi,
            'urutan' => $this->resource->urutan,
            'is_active' => $this->resource->is_active,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'kurikulum' => $this->resource->kurikulum,
            'obeKategori' => $this->resource->obeKategori,
        ];
    }
}