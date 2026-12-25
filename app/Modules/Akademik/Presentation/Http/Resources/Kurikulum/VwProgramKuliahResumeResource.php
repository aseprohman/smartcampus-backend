<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class VwProgramKuliahResumeResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'nama_prodi' => $this->resource->nama_prodi,
            'angkatan' => $this->resource->angkatan,
            'kelas_program' => $this->resource->kelas_program,
            'kurikulum' => $this->resource->kurikulum,
            'is_active' => $this->resource->is_active,
            'jumlah_mahasiswa' => $this->resource->jumlah_mahasiswa,
            'jumlah_rombel' => $this->resource->jumlah_rombel,
            'matkul_no_pengampu' => $this->resource->matkul_no_pengampu,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,

        ];
    }
}