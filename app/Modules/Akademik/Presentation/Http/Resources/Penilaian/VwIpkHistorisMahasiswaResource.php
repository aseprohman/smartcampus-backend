<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Penilaian;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class VwIpkHistorisMahasiswaResource extends BaseJsonResource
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
            'id_mahasiswa' => $this->resource->id_mahasiswa,
            'nim' => $this->resource->nim,
            'nama' => $this->resource->nama,
            'jumlah_matkul_ipk' => $this->resource->jumlah_matkul_ipk,
            'jumlah_sks_ipk' => $this->resource->jumlah_sks_ipk,
            'ipk' => $this->resource->ipk,

        ];
    }
}