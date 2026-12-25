<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MMatkulResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'kode' => $this->resource->kode,
            'nama_matkul_ind' => $this->resource->nama_matkul_ind,
            'singkatan_matkul_ind' => $this->resource->singkatan_matkul_ind,
            'nama_matkul_eng' => $this->resource->nama_matkul_eng,
            'singkatan_matkul_eng' => $this->resource->singkatan_matkul_eng,
            'sks_teori' => $this->resource->sks_teori,
            'sks_praktikum' => $this->resource->sks_praktikum,
            'sks_praktikum_lapangan' => $this->resource->sks_praktikum_lapangan,
            'sks' => $this->resource->sks,
            'is_active' => $this->resource->is_active,
            'min_bobot' => $this->resource->min_bobot,
            'id_matkul_sifat' => $this->resource->id_matkul_sifat,
            'id_matkul_kelompok' => $this->resource->id_matkul_kelompok,
            'id_kurikulum_jenis' => $this->resource->id_kurikulum_jenis,
            'info' => $this->resource->info,
            'sks_simulasi' => $this->resource->sks_simulasi,
            'min_ipk' => $this->resource->min_ipk,
            'jml_pertemuan' => $this->resource->jml_pertemuan,
            'semester' => $this->resource->semester,
            'ada_sap' => $this->resource->ada_sap,
            'ada_silabus' => $this->resource->ada_silabus,
            'ada_bahan_ajar' => $this->resource->ada_bahan_ajar,
            'ada_acara_praktek' => $this->resource->ada_acara_praktek,
            'ada_diktat' => $this->resource->ada_diktat,
            'id_feeder' => $this->resource->id_feeder,
            'is_change' => $this->resource->is_change,
            'id_prodi' => $this->resource->id_prodi,
            'is_wajib' => $this->resource->is_wajib,
            'is_matkul_praktikum' => $this->resource->is_matkul_praktikum,
            'label' => $this->resource->label,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'matkulSifat' => $this->resource->matkulSifat,
            'matkulKelompok' => $this->resource->matkulKelompok,
            'kurikulumJenis' => $this->resource->kurikulumJenis,
            'prodi' => $this->resource->prodi,
        ];
    }
}
