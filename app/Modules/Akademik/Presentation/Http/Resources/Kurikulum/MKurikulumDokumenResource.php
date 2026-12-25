<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MKurikulumDokumenResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_kurikulum' => $this->resource->id_kurikulum,
            'id_file' => $this->resource->id_file,
            'keterangan' => $this->resource->keterangan,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'kurikulum' => $this->resource->kurikulum,
            'file' => $this->resource->file,
            'id_file_preview' => $this->resource->file?->file_preview,
        ];
    }
}