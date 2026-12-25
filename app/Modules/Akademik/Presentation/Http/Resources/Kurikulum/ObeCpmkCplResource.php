<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class ObeCpmkCplResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_obe_cpmk' => $this->resource->id_obe_cpmk,
            'id_obe_cpl' => $this->resource->id_obe_cpl,
            'bobot_kontribusi' => $this->resource->bobot_kontribusi,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'obeCpl' => $this->resource->obeCpl,
            'obeCpmk' => $this->resource->obeCpmk,
        ];
    }
}