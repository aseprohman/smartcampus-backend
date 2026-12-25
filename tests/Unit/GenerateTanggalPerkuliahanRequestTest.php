<?php

namespace Tests\Unit;

use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\GenerateTanggalPerkuliahanRequest;
use Illuminate\Container\Container;
use Illuminate\Validation\Factory;
use Tests\TestCase;

final class GenerateTanggalPerkuliahanRequestTest extends TestCase
{
    public function test_id_jadwal_cannot_be_combined_with_other_filters(): void
    {
        $request = GenerateTanggalPerkuliahanRequest::create('/', 'POST', [
            'id_jadwal' => 10,
            'id_prodi' => 7,
        ]);

        /** @var Factory $factory */
        $factory = Container::getInstance()->make('validator');
        $validator = $factory->make($request->all(), $request->rules());

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('id_jadwal', $validator->errors()->toArray());
    }

    public function test_id_jadwal_cannot_be_combined_with_prodi_kelas(): void
    {
        $request = GenerateTanggalPerkuliahanRequest::create('/', 'POST', [
            'id_jadwal' => 10,
            'id_prodi_kelas' => 3,
        ]);

        /** @var Factory $factory */
        $factory = Container::getInstance()->make('validator');
        $validator = $factory->make($request->all(), $request->rules());

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('id_jadwal', $validator->errors()->toArray());
    }

    public function test_at_least_one_filter_is_required(): void
    {
        $request = GenerateTanggalPerkuliahanRequest::create('/', 'POST');

        /** @var Factory $factory */
        $factory = Container::getInstance()->make('validator');
        $validator = $factory->make($request->all(), $request->rules());

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('id_jadwal', $validator->errors()->toArray());
    }

    public function test_tahun_akademik_is_required_for_filter_mode(): void
    {
        $request = GenerateTanggalPerkuliahanRequest::create('/', 'POST', [
            'id_prodi' => 7,
        ]);

        /** @var Factory $factory */
        $factory = Container::getInstance()->make('validator');
        $validator = $factory->make($request->all(), $request->rules());

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('id_tahun_akademik', $validator->errors()->toArray());
    }
}
