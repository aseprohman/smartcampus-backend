<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\KRS;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class VwKontrakStudiResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_mahasiswa' => $this->resource->id_mahasiswa,
            'id_prodi' => $this->resource->id_prodi,
            'prodi' => $this->resource->prodi,
            'id_prodi_kelas' => $this->resource->id_prodi_kelas,
            'prodi_kelas' => $this->resource->prodi_kelas,
            'id_periode_masuk' => $this->resource->id_periode_masuk,
            'angkatan' => $this->resource->angkatan,
            'nama' => $this->resource->nama,
            'nim' => $this->resource->nim,
            'id_krs_mahasiswa' => $this->resource->id_krs_mahasiswa,
            'id_tahun_akademik' => $this->resource->id_tahun_akademik,
            'status' => $this->resource->status,
            // The legacy view value does not account for manual unlocks and
            // may use a stale materialized flag source. The read query adds
            // the final value from the same live source as Flag Kartu.
            'boleh_krs' => $this->resource->eligibility_krs ?? $this->resource->boleh_krs,
            'id_status_mahasiswa' => $this->resource->id_status_mahasiswa,
            'status_mahasiswa' => $this->resource->status_mahasiswa,
            'is_approve' => $this->resource->is_approve,
            'is_mbkm' => $this->resource->is_mbkm,
            'tgl_approve' => $this->resource->tgl_approve,
            'tgl_diajukan' => $this->resource->tgl_diajukan,
            'dosen' => $this->resource->dosen

        ];
    }
}
