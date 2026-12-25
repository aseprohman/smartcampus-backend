<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Master;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class ProgramKuliahResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_prodi' => $this->resource->id_prodi,
            'id_tahun_akademik' => $this->resource->id_tahun_akademik,
            'is_active' => $this->resource->is_active,
            'quotas' => $this->resource->quotas,
            'info' => $this->resource->info,
            'id_prodi_kelas' => $this->resource->id_prodi_kelas,
            'id_kurikulum' => $this->resource->id_kurikulum,
            'target_mahasiswa' => $this->resource->target_mahasiswa,
            'jml_ikut_seleksi' => $this->resource->jml_ikut_seleksi,
            'jml_lulus_seleksi' => $this->resource->jml_lulus_seleksi,
            'jml_daftar_ulang' => $this->resource->jml_daftar_ulang,
            'jml_mundur' => $this->resource->jml_mundur,
            'jml_mgu_pertemuan' => $this->resource->jml_mgu_pertemuan,
            'tgl_awal' => $this->resource->tgl_awal,
            'tgl_akhir' => $this->resource->tgl_akhir,
            'label' => collect([
                $this->resource->prodi?->prodi ?? $this->resource->prodi?->label,
                $this->resource->prodiKelas?->kelas ?? $this->resource->prodiKelas?->label,
                $this->resource->tahunAkademik?->angkatan,
            ])->filter()->implode(' · '),
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'prodi' => $this->resource->prodi,
            'tahunAkademik' => $this->resource->tahunAkademik,
            'prodiKelas' => $this->resource->prodiKelas,
            'kurikulum' => $this->resource->kurikulum,
        ];
    }
}
