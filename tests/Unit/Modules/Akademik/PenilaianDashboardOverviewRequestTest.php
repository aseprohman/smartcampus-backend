<?php

namespace Tests\Unit\Modules\Akademik;

use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\PenilaianDashboardOverviewRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class PenilaianDashboardOverviewRequestTest extends TestCase
{
    public function test_it_normalizes_supported_filters(): void
    {
        $request = PenilaianDashboardOverviewRequest::create(
            '/api/akademik/penilaian/dashboard',
            'GET',
            [
                'id_tahun_akademik' => '52',
                'id_prodi' => '4',
                'trend_limit' => '6',
                'risk_limit' => '15',
            ],
        );
        $validator = Validator::make($request->all(), $request->rules());
        $request->setValidator($validator);

        self::assertFalse($validator->fails());
        self::assertSame([
            'id_tahun_akademik' => 52,
            'id_prodi' => 4,
            'trend_limit' => 6,
            'risk_limit' => 15,
        ], $request->toFilters());
    }

    public function test_it_rejects_invalid_limits(): void
    {
        $request = PenilaianDashboardOverviewRequest::create(
            '/api/akademik/penilaian/dashboard',
            'GET',
            [
                'trend_limit' => 2,
                'risk_limit' => 30,
            ],
        );
        $validator = Validator::make($request->all(), $request->rules());

        self::assertTrue($validator->fails());
        self::assertSame(
            ['trend_limit', 'risk_limit'],
            array_keys($validator->errors()->toArray()),
        );
    }
}
