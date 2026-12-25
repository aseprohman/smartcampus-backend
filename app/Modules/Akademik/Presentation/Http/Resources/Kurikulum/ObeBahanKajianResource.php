<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class ObeBahanKajianResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_kurikulum' => $this->resource->id_kurikulum,
            'nama_bahan_kajian' => $this->resource->nama_bahan_kajian,
            'deskripsi' => $this->resource->deskripsi,
            'kelompok' => $this->resource->kelompok,
            'id_file' => $this->resource->id_file,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'file' => $this->resource->file,
            'kurikulum' => $this->resource->kurikulum,
            'id_file_preview' => $this->resource->file?->file_preview,
        ];
    }
}