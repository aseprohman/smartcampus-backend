<?php

namespace Tests\Unit;

use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\KurikulumAnalyticsOverviewResource;
use Illuminate\Http\Request;
use Tests\TestCase;

final class KurikulumAnalyticsOverviewResourceTest extends TestCase
{
    public function test_resource_exposes_dashboard_contract_without_raw_models(): void
    {
        $payload = array_fill_keys([
            'as_of', 'effective_filters', 'filter_options', 'metrics', 'alignment_flow',
            'coverage', 'rps_status', 'issues', 'course_readiness',
        ], []);
        $payload['as_of'] = '2026-08-01T10:00:00+07:00';

        $result = KurikulumAnalyticsOverviewResource::make($payload)->resolve(new Request);

        self::assertSame(array_keys($payload), array_keys($result));
        self::assertSame('2026-08-01T10:00:00+07:00', $result['as_of']);
    }
}
