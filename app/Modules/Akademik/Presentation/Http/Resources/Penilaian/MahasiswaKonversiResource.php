<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Penilaian;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MahasiswaKonversiResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_mahasiswa' => $this->resource->id_mahasiswa,
            'is_valid' => $this->resource->is_valid,
            'id_pt_asal' => $this->resource->id_pt_asal,
            'id_prodi_all' => $this->resource->id_prodi_all,
            'datas' => $this->resource->datas,
            'notes' => $this->resource->notes,
            'id_mahasiswa_aktivitas' => $this->resource->id_mahasiswa_aktivitas,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'id_tahun_akademik' => $this->resource->id_tahun_akademik,
            'nim' => $this->resource->mahasiswa?->nim,
            'nama' => $this->resource->mahasiswa?->hrBiodata?->nama_lengkap,
            'id_prodi' => $this->resource->mahasiswa?->id_prodi,
            'mahasiswa' => $this->resource->mahasiswa,
            'ptAsal' => $this->resource->ptAsal,
            'prodiAll' => $this->resource->prodiAll,
            'mahasiswaAktivitas' => $this->resource->mahasiswaAktivitas,
            'tahunAkademik' => $this->resource->tahunAkademik,
        ];
    }
}
