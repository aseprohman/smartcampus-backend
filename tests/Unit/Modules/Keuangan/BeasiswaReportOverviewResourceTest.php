<?php

namespace Tests\Unit\Modules\Keuangan;

use App\Modules\Keuangan\Presentation\Http\Resources\Beasiswa\Report\BeasiswaReportOverviewResource;
use Illuminate\Http\Request;
use Tests\TestCase;

final class BeasiswaReportOverviewResourceTest extends TestCase
{
    public function test_it_exposes_only_the_report_contract(): void
    {
        $keys = ['as_of', 'currency', 'effective_filters', 'filter_options', 'kpis', 'period_trend', 'by_type', 'by_sponsor', 'top_scholarships', 'by_program', 'recent_recipients'];
        $payload = array_fill_keys($keys, []);
        $payload['as_of'] = '2026-08-02T10:00:00+07:00';
        $payload['currency'] = 'IDR';
        $payload['internal'] = 'hidden';

        $resolved = BeasiswaReportOverviewResource::make($payload)->resolve(Request::create('/'));
        self::assertSame($keys, array_keys($resolved));
        self::assertArrayNotHasKey('internal', $resolved);
    }
}
