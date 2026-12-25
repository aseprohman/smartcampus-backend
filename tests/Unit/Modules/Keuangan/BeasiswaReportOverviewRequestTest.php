<?php

namespace Tests\Unit\Modules\Keuangan;

use App\Modules\Keuangan\Presentation\Http\Requests\Beasiswa\Report\BeasiswaReportOverviewRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class BeasiswaReportOverviewRequestTest extends TestCase
{
    public function test_it_normalizes_supported_filters(): void
    {
        $request = BeasiswaReportOverviewRequest::create('/api/keuangan/beasiswa/report/overview', 'GET', [
            'id_tahun_akademik' => '12', 'id_fakultas_jurusan' => '2', 'id_prodi' => '8',
            'id_jenis_beasiswa' => '3', 'id_beasiswa' => '9', 'limit' => '15',
        ]);
        $validator = Validator::make($request->all(), $request->rules());
        $request->setValidator($validator);

        self::assertFalse($validator->fails());
        self::assertSame([
            'id_tahun_akademik' => 12, 'id_fakultas_jurusan' => 2, 'id_prodi' => 8,
            'id_jenis_beasiswa' => 3, 'id_beasiswa' => 9, 'limit' => 15,
        ], $request->toFilters());
    }

    public function test_it_rejects_invalid_identifiers_and_limit(): void
    {
        $request = BeasiswaReportOverviewRequest::create('/', 'GET', ['id_prodi' => 0, 'limit' => 30]);
        $validator = Validator::make($request->all(), $request->rules());
        self::assertTrue($validator->fails());
        self::assertSame(['id_prodi', 'limit'], array_keys($validator->errors()->toArray()));
    }
}
