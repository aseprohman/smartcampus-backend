<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Perwalian;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class DosenPerwalianResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_mahasiswa' => $this->resource->id_mahasiswa,
            'id_dosen' => $this->resource->id_dosen,
            'id_tahun_akademik' => $this->resource->id_tahun_akademik,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'dosen' => $this->resource->dosen,
            'tahunAkademik' => $this->resource->tahunAkademik,
            'mahasiswa' => $this->resource->mahasiswa,
        ];
    }
}