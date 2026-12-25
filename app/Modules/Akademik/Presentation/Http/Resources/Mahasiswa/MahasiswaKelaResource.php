<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Mahasiswa;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MahasiswaKelaResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'kelas' => $this->resource->kelas,
            'jumlah' => $this->resource->jumlah,
            'id_program_kuliah' => $this->resource->id_program_kuliah,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
        ];
    }
}