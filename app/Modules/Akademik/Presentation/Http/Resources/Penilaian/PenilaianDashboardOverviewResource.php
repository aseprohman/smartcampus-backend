<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Penilaian;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class PenilaianDashboardOverviewResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'as_of' => $this->resource['as_of'],
            'effective_filters' => $this->resource['effective_filters'],
            'filter_options' => $this->resource['filter_options'],
            'kpis' => $this->resource['kpis'],
            'completion_by_program' => $this->resource['completion_by_program'],
            'completion_buckets' => $this->resource['completion_buckets'],
            'grade_distribution' => $this->resource['grade_distribution'],
            'ipk_trend' => $this->resource['ipk_trend'],
            'cohort_ipk' => $this->resource['cohort_ipk'],
            'outcome_attainment' => $this->resource['outcome_attainment'],
            'risk_classes' => $this->resource['risk_classes'],
            'conversion_summary' => $this->resource['conversion_summary'],
        ];
    }
}
