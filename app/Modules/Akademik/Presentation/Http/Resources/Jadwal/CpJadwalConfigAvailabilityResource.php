<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Jadwal;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class CpJadwalConfigAvailabilityResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_dosen' => $this->resource->id_dosen,
            'id_hari' => $this->resource->id_hari,
            'start_time' => $this->resource->start_time,
            'end_time' => $this->resource->end_time,
            'is_available' => $this->resource->is_available,
            'dosen' => $this->resource->dosen,
            'hari' => $this->resource->hari,
            'label' => $this->resource->label,
        ];
    }
}