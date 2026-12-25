<?php

namespace Tests\Unit\Modules\Keuangan;

use App\Modules\Keuangan\Presentation\Http\Requests\Analytics\KeuanganAnalyticsOverviewRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class KeuanganAnalyticsOverviewRequestTest extends TestCase
{
    public function test_it_normalizes_supported_filters(): void
    {
        $request = KeuanganAnalyticsOverviewRequest::create(
            '/api/keuangan/analytics/overview',
            'GET',
            [
                'id_tahun_akademik' => '12',
                'id_fakultas_jurusan' => '3',
                'id_prodi' => '8',
                'date_from' => '2026-01-01',
                'date_to' => '2026-03-31',
                'trend_limit' => '6',
                'risk_limit' => '15',
                'breakdown' => 'fakultas',
            ],
        );
        $validator = Validator::make($request->all(), $request->rules());
        $request->setValidator($validator);

        self::assertFalse($validator->fails());
        self::assertSame([
            'id_tahun_akademik' => 12,
            'id_fakultas_jurusan' => 3,
            'id_prodi' => 8,
            'date_from' => '2026-01-01',
            'date_to' => '2026-03-31',
            'trend_limit' => 6,
            'risk_limit' => 15,
            'breakdown' => 'fakultas',
        ], $request->toFilters());
    }

    public function test_it_rejects_invalid_date_range_and_limits(): void
    {
        $request = KeuanganAnalyticsOverviewRequest::create(
            '/api/keuangan/analytics/overview',
            'GET',
            [
                'date_from' => '2026-03-31',
                'date_to' => '2026-01-01',
                'trend_limit' => 30,
                'risk_limit' => 2,
                'breakdown' => 'mahasiswa',
            ],
        );
        $validator = Validator::make($request->all(), $request->rules());

        self::assertTrue($validator->fails());
        self::assertSame(
            ['date_to', 'trend_limit', 'risk_limit', 'breakdown'],
            array_keys($validator->errors()->toArray()),
        );
    }
}
