<?php

namespace Tests\Unit\Modules\Keuangan;

use App\Modules\Keuangan\Presentation\Http\Resources\Analytics\KeuanganAnalyticsOverviewResource;
use Illuminate\Http\Request;
use Tests\TestCase;

final class KeuanganAnalyticsOverviewResourceTest extends TestCase
{
    public function test_it_exposes_only_the_dashboard_contract(): void
    {
        $payload = [
            'as_of' => '2026-07-29T10:00:00+07:00',
            'currency' => 'IDR',
            'effective_filters' => [],
            'filter_options' => [],
            'kpis' => [],
            'semester_trend' => [],
            'daily_payments' => [],
            'composition' => [],
            'aging' => [],
            'treemap' => [],
            'risk_rows' => [],
            'internal_debug' => 'must-not-leak',
        ];

        $resolved = KeuanganAnalyticsOverviewResource::make($payload)
            ->resolve(Request::create('/api/keuangan/analytics/overview'));

        self::assertSame(
            [
                'as_of',
                'currency',
                'effective_filters',
                'filter_options',
                'kpis',
                'semester_trend',
                'daily_payments',
                'composition',
                'aging',
                'treemap',
                'risk_rows',
            ],
            array_keys($resolved),
        );
        self::assertArrayNotHasKey('internal_debug', $resolved);
    }
}
