<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Penilaian;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MahasiswaNilaiMatkulResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_mahasiswa' => $this->resource->id_mahasiswa,
            'id_tahun_akademik' => $this->resource->id_tahun_akademik,
            'id_matkul' => $this->resource->id_matkul,
            'nilai' => $this->resource->nilai,
            'bobot' => $this->resource->bobot,
            'grade' => $this->resource->grade,
            'is_lulus' => $this->resource->is_lulus,
            'is_publish' => $this->resource->is_publish,
            'is_final' => $this->resource->is_final,
            'semester' => $this->resource->semester,
            'id_krs_mahasiswa_matkul' => $this->resource->id_krs_mahasiswa_matkul,
            'is_upload' => $this->resource->is_upload,
            'is_konversi' => $this->resource->is_konversi,
            'id_mahasiswa_konversi_nilai' => $this->resource->id_mahasiswa_konversi_nilai,
            'is_transfer' => $this->resource->is_transfer,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'mahasiswa' => $this->resource->mahasiswa,
            'krsMahasiswaMatkul' => $this->resource->krsMahasiswaMatkul,
            'tahunAkademik' => $this->resource->tahunAkademik,
            'matkul' => $this->resource->matkul,
            'mahasiswaKonversiNilai' => $this->resource->mahasiswaKonversiNilai,
        ];
    }
}