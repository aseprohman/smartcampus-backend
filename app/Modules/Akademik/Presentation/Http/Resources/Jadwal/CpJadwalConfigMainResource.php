<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Jadwal;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class CpJadwalConfigMainResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'key_config' => $this->resource->key_config,
            'value_char' => $this->resource->value_char,
            'value_int' => $this->resource->value_int,
            'value_bool' => $this->resource->value_bool,
            'value_jam' => $this->resource->value_jam,
            'value_date' => $this->resource->value_date,
            'label' => $this->resource->label,
        ];
    }
}