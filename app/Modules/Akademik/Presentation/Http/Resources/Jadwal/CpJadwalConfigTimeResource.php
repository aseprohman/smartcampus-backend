<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Jadwal;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class CpJadwalConfigTimeResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_prodi' => $this->resource->id_prodi,
            'id_prodi_kelas' => $this->resource->id_prodi_kelas,
            'id_hari' => $this->resource->id_hari,
            'start_time' => $this->resource->start_time,
            'end_time' => $this->resource->end_time,
            'is_unlisted' => $this->resource->is_unlisted,
            'id_ruangan' => $this->resource->id_ruangan,
            'hari' => $this->resource->hari,
            'prodi' => $this->resource->prodi,
            'prodiKelas' => $this->resource->prodiKelas,
            'ruangan' => $this->resource->ruangan,
            'label' => $this->resource->label,
        ];
    }
}