<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Dosen;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class DosenPenugasanResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_dosen' => $this->resource->id_dosen,
            'nomor' => $this->resource->nomor,
            'tanggal' => $this->resource->tanggal,
            'tanggal_mulai' => $this->resource->tanggal_mulai,
            'tahun' => $this->resource->tahun,
            'tgl_create' => $this->resource->tgl_create,
            'tgl_ptk_keluar' => $this->resource->tgl_ptk_keluar,
            'id_stat_pegawai' => $this->resource->id_stat_pegawai,
            'id_jns_keluar' => $this->resource->id_jns_keluar,
            'id_ikatan_kerja' => $this->resource->id_ikatan_kerja,
            'id_registrasi_dosen' => $this->resource->id_registrasi_dosen,
            'id_prodi' => $this->resource->id_prodi,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'dosen' => $this->resource->dosen,
            'ikatanKerja' => $this->resource->ikatanKerja,
        ];
    }
}