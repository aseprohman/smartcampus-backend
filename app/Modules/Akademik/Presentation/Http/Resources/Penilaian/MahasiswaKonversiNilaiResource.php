<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Penilaian;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MahasiswaKonversiNilaiResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_mahasiswa_konversi' => $this->resource->id_mahasiswa_konversi,
            'kode_mk_asal' => $this->resource->kode_mk_asal,
            'mk_asal' => $this->resource->mk_asal,
            'sks_asal' => $this->resource->sks_asal,
            'nilai_asal' => $this->resource->nilai_asal,
            'id_matkul' => $this->resource->id_matkul,
            'nilai' => $this->resource->nilai,
            'grade' => $this->resource->grade,
            'sks' => $this->resource->sks,
            'nilai_huruf_asal' => $this->resource->nilai_huruf_asal,
            'id_feeder' => $this->resource->id_feeder,
            'id_transfer' => $this->resource->id_transfer,
            'id_konversi_aktivitas' => $this->resource->id_konversi_aktivitas,
            'id_anggota' => $this->resource->id_anggota,
            'is_kampus_merdeka' => $this->resource->is_kampus_merdeka,
            'id_tahun_akademik' => $this->resource->id_tahun_akademik,
            'is_upload' => $this->resource->is_upload,
            'nilai_angka' => $this->resource->nilai_angka,
            'is_copy' => $this->resource->is_copy,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'mahasiswaKonversi' => $this->resource->mahasiswaKonversi,
            'matkul' => $this->resource->matkul,
            'tahunAkademik' => $this->resource->tahunAkademik,
        ];
    }
}