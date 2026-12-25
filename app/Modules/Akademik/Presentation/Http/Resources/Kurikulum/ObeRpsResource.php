<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class ObeRpsResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_kurikulum_matkul' => $this->resource->id_kurikulum_matkul,
            'id_tahun_akademik' => $this->resource->id_tahun_akademik,
            'id_dosen_staff_penyusun' => $this->resource->id_dosen_staff_penyusun,
            'kode_dokumen' => $this->resource->kode_dokumen,
            'versi' => $this->resource->versi,
            'deskripsi' => $this->resource->deskripsi,
            'pustaka' => $this->resource->pustaka,
            'status' => $this->resource->status,
            'id_dosen_staff_approved_by' => $this->resource->id_dosen_staff_approved_by,
            'approved_at' => $this->resource->approved_at,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'dosenStaffApprovedBy' => $this->resource->dosenStaffApprovedBy,
            'dosenStaffPenyusun' => $this->resource->dosenStaffPenyusun,
            'kurikulumMatkul' => $this->resource->kurikulumMatkul,
            'tahunAkademik' => $this->resource->tahunAkademik,
        ];
    }
}