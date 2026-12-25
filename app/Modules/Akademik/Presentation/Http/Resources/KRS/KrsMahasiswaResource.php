<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\KRS;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class KrsMahasiswaResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_prodi' => $this->resource->id_prodi,
            'id_mahasiswa' => $this->resource->id_mahasiswa,
            'id_tahun_akademik' => $this->resource->id_tahun_akademik,
            'is_approve' => $this->resource->is_approve,
            'is_mbkm' => $this->resource->is_mbkm,
            'keterangan' => $this->resource->keterangan,
            'tgl_approve' => $this->resource->tgl_approve,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'status' => $this->resource->status,
            'mahasiswa' => $this->resource->mahasiswa,
            'prodi' => $this->resource->prodi,
            'tahunAkademik' => $this->resource->tahunAkademik,
        ];
    }
}