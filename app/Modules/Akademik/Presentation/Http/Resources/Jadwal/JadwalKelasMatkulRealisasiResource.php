<?php
// Generated baseline; customized by backend-builder. Reconcile before regeneration.

namespace App\Modules\Akademik\Presentation\Http\Resources\Jadwal;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class JadwalKelasMatkulRealisasiResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_jadwal_kelas_matkul_planning' => $this->resource->id_jadwal_kelas_matkul_planning,
            'id_jadwal_kelas_matkul' => $this->resource->planning?->id_jadwal_kelas_matkul,
            'tanggal' => $this->resource->tanggal,
            'id_matkul' => $this->resource->id_matkul,
            'sks' => $this->resource->sks,
            'id_ruangan' => $this->resource->id_ruangan,
            'jam_start' => $this->resource->jam_start,
            'jam_end' => $this->resource->jam_end,
            'id_dosen_pengawas' => $this->resource->id_dosen_pengawas,
            'is_uts' => $this->resource->is_uts,
            'is_uas' => $this->resource->is_uas,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'is_online' => $this->resource->is_online,
            'webinar' => $this->resource->webinar,
            'id_zoom_meeting' => $this->resource->id_zoom_meeting,
            'dosenPengawas' => $this->resource->dosenPengawas,
            'matkul' => $this->resource->matkul,
            'ruangan' => $this->resource->ruangan,
            'planning' => $this->resource->planning
        ];
    }
}
