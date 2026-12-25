<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Penilaian;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class StudiTranskripNilaiResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_matkul' => $this->resource->id_matkul,
            'bobot' => $this->resource->bobot,
            'grade' => $this->resource->grade,
            'is_lulus' => $this->resource->is_lulus,
            'semester' => $this->resource->semester,
            'id_studi_transkrip' => $this->resource->id_studi_transkrip,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'nilai' => $this->resource->nilai,
            'sks' => $this->resource->sks,
            'id_konversi_aktivitas' => $this->resource->id_konversi_aktivitas,
            'id_nilai_transfer' => $this->resource->id_nilai_transfer,
            'id_jadwal_kelas_matkul' => $this->resource->id_jadwal_kelas_matkul,
            'id' => $this->resource->id,
            'id_mahasiswa' => $this->resource->id_mahasiswa,
            'matkul' => $this->resource->matkul,
            'studiTranskrip' => $this->resource->studiTranskrip,
        ];
    }
}