<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Jadwal;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class JadwalKelasWidgetResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'filters' => $this->resource['filters'],
            'summary' => $this->resource['summary'],
            'columns' => $this->resource['columns'],
            'rows' => $this->resource['rows']
            //'events' => $this->resource['events'],
        ];
    }
}
