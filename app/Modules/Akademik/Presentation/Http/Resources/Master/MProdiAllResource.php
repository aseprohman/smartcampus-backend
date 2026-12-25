<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Master;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MProdiAllResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_perguruan_tinggi' => $this->resource->id_perguruan_tinggi,
            'kode' => $this->resource->kode,
            'prodi' => $this->resource->prodi,
            'status' => $this->resource->status,
            'id_jenjang_pendidikan' => $this->resource->id_jenjang_pendidikan,
            'id_feeder' => $this->resource->id_feeder,
            'label' => $this->resource->label,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'perguruanTinggi' => $this->resource->perguruanTinggi,
            'jenjangPendidikan' => $this->resource->jenjangPendidikan,
        ];
    }
}