<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Jadwal;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class CpJadwalConfigRoomMatkulResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'start_time' => $this->resource->start_time,
            'end_time' => $this->resource->end_time,
            'id_ruangan' => $this->resource->id_ruangan,
            'id_matkul' => $this->resource->id_matkul,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'matkul' => $this->resource->matkul,
            'ruangan' => $this->resource->ruangan,
        ];
    }
}