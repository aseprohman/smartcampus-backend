<?php

namespace Tests\Unit\Modules\Akademik;

use App\Modules\Akademik\Presentation\Http\Resources\Penilaian\PenilaianDashboardOverviewResource;
use Illuminate\Http\Request;
use Tests\TestCase;

final class PenilaianDashboardOverviewResourceTest extends TestCase
{
    public function test_it_exposes_only_the_dashboard_contract(): void
    {
        $payload = [
            'as_of' => '2026-07-29T10:00:00+07:00',
            'effective_filters' => [],
            'filter_options' => [],
            'kpis' => [],
            'completion_by_program' => [],
            'completion_buckets' => [],
            'grade_distribution' => [],
            'ipk_trend' => [],
            'cohort_ipk' => [],
            'outcome_attainment' => [],
            'risk_classes' => [],
            'conversion_summary' => [],
            'internal_debug' => 'must-not-leak',
        ];

        $resolved = PenilaianDashboardOverviewResource::make($payload)
            ->resolve(Request::create('/api/akademik/penilaian/dashboard'));

        self::assertSame(
            [
                'as_of',
                'effective_filters',
                'filter_options',
                'kpis',
                'completion_by_program',
                'completion_buckets',
                'grade_distribution',
                'ipk_trend',
                'cohort_ipk',
                'outcome_attainment',
                'risk_classes',
                'conversion_summary',
            ],
            array_keys($resolved),
        );
        self::assertArrayNotHasKey('internal_debug', $resolved);
    }
}
