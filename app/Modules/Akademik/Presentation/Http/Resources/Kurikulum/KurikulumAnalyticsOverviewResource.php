<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kurikulum;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class KurikulumAnalyticsOverviewResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'as_of' => $this->resource['as_of'],
            'effective_filters' => $this->resource['effective_filters'],
            'filter_options' => $this->resource['filter_options'],
            'metrics' => $this->resource['metrics'],
            'alignment_flow' => $this->resource['alignment_flow'],
            'coverage' => $this->resource['coverage'],
            'rps_status' => $this->resource['rps_status'],
            'issues' => $this->resource['issues'],
            'course_readiness' => $this->resource['course_readiness'],
        ];
    }
}
