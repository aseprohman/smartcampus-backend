<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Penilaian;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class VwResumeIpkProdiAngkatanResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_tahun_akademik' => $this->resource->id_tahun_akademik,
            'tahun_akademik' => $this->resource->tahun_akademik,
            'id_prodi' => $this->resource->id_prodi,
            'kode_prodi' => $this->resource->kode_prodi,
            'prodi' => $this->resource->prodi,
            'id_periode_masuk' => $this->resource->id_periode_masuk,
            'tahun_angkatan' => $this->resource->tahun_angkatan,
            'angkatan' => $this->resource->angkatan,
            'jumlah_mahasiswa' => $this->resource->jumlah_mahasiswa,
            'ipk_tertinggi' => $this->resource->ipk_tertinggi,
            'mahasiswa_ipk_tertinggi' => $this->resource->mahasiswa_ipk_tertinggi,
            'ipk_terendah' => $this->resource->ipk_terendah,
            'mahasiswa_ipk_terendah' => $this->resource->mahasiswa_ipk_terendah,

        ];
    }
}