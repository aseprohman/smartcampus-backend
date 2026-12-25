<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Jadwal;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class JadwalKelasDosenResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_jadwal_kelas_matkul' => $this->resource->id_jadwal_kelas_matkul,
            'id_dosen' => $this->resource->id_dosen,
            'is_primary' => $this->resource->is_primary,
            'is_upload' => $this->resource->is_upload,
            'id_aktivitas_mengajar' => $this->resource->id_aktivitas_mengajar,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'jadwalKelasMatkul' => $this->resource->jadwalKelasMatkul,
            'dosen' => $this->resource->dosen,
        ];
    }
}