<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\KRS;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class KrsMahasiswaMatkulResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_krs_mahasiswa' => $this->resource->id_krs_mahasiswa,
            'id_matkul' => $this->resource->id_matkul,
            'sks' => $this->resource->sks,
            'id_jadwal_kelas_matkul' => $this->resource->id_jadwal_kelas_matkul,
            'is_upload' => $this->resource->is_upload,
            'is_approve' => $this->resource->is_approve,
            'notes' => $this->resource->notes,
            'is_mbkm' => $this->resource->is_mbkm,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'status' => $this->resource->status,
            'krsMahasiswa' => $this->resource->krsMahasiswa,
            'matkul' => $this->resource->matkul,
            'jadwalKelasMatkul' => $this->resource->jadwalKelasMatkul,
        ];
    }
}