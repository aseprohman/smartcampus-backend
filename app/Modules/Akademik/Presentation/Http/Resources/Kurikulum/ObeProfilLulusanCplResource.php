<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class ObeProfilLulusanCplResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_obe_profil_lulusan' => $this->resource->id_obe_profil_lulusan,
            'id_obe_cpl' => $this->resource->id_obe_cpl,
            'bobot_kontribusi' => $this->resource->bobot_kontribusi,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'obeCpl' => $this->resource->obeCpl,
            'obeProfilLulusan' => $this->resource->obeProfilLulusan,
        ];
    }
}