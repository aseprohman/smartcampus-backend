<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Dosen;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class DosenMengajarResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_dosen' => $this->resource->id_dosen,
            'id_tahun_akademik' => $this->resource->id_tahun_akademik,
            'id_matkul' => $this->resource->id_matkul,
            'id_jadwal_kelas_matkul' => $this->resource->id_jadwal_kelas_matkul,
            'nama_kelas' => $this->resource->nama_kelas,
            'rencana_pertemuan' => $this->resource->rencana_pertemuan,
            'realisasi_pertemuan' => $this->resource->realisasi_pertemuan,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'dosen' => $this->resource->dosen,
            'tahunAkademik' => $this->resource->tahunAkademik,
            'matkul' => $this->resource->matkul,
        ];
    }
}