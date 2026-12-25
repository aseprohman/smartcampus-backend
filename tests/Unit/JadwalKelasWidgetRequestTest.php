<?php

namespace Tests\Unit;

use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\JadwalKelasWidgetRequest;
use Illuminate\Contracts\Validation\Validator;
use Mockery;
use Tests\TestCase;

final class JadwalKelasWidgetRequestTest extends TestCase
{
    public function test_it_exposes_and_maps_the_additional_widget_filters(): void
    {
        $input = [
            'id_tahun_akademik' => 52,
            'id_prodi' => 3,
            'id_prodi_kelas' => 8,
            'id_hari' => 1,
            'id_matkul' => 101,
            'kelas' => '  A  ',
            'id_dosen' => 77,
            'is_online' => 0,
        ];
        $request = JadwalKelasWidgetRequest::create('/', 'GET', $input);
        $validator = Mockery::mock(Validator::class);
        $validator->shouldReceive('validated')->andReturn($input);
        $request->setValidator($validator);

        self::assertArrayHasKey('id_matkul', $request->rules());
        self::assertArrayHasKey('id_prodi_kelas', $request->rules());
        self::assertArrayHasKey('kelas', $request->rules());
        self::assertArrayHasKey('id_dosen', $request->rules());
        self::assertSame([
            'id_tahun_akademik' => 52,
            'id_prodi' => 3,
            'id_prodi_kelas' => 8,
            'id_hari' => 1,
            'id_matkul' => 101,
            'kelas' => 'A',
            'id_dosen' => 77,
            'is_online' => 0,
        ], $request->toFilters());
    }
}
