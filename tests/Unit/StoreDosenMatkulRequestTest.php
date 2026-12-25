<?php

namespace Tests\Unit;

use App\Modules\Akademik\Presentation\Http\Requests\Dosen\StoreDosenMatkulRequest;
use Illuminate\Container\Container;
use Illuminate\Validation\Factory;
use Tests\TestCase;

final class StoreDosenMatkulRequestTest extends TestCase
{
    public function test_it_maps_multiple_matkul_ids_to_create_data(): void
    {
        $request = StoreDosenMatkulRequest::create('/', 'POST', [
            'id_dosen' => 63,
            'id_matkul' => [2852, 2853],
        ]);

        /** @var Factory $factory */
        $factory = Container::getInstance()->make('validator');
        $validator = $factory->make($request->all(), $request->rules());
        $request->setValidator($validator);

        $data = $request->toData();

        self::assertSame(63, $data->dosenId);
        self::assertSame([2852, 2853], $data->matkulIds);
    }

    public function test_it_rejects_scalar_matkul_id(): void
    {
        $request = StoreDosenMatkulRequest::create('/', 'POST', [
            'id_dosen' => 63,
            'id_matkul' => 2852,
        ]);

        /** @var Factory $factory */
        $factory = Container::getInstance()->make('validator');
        $validator = $factory->make($request->all(), $request->rules());

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('id_matkul', $validator->errors()->toArray());
    }

    public function test_it_rejects_duplicate_matkul_ids(): void
    {
        $request = StoreDosenMatkulRequest::create('/', 'POST', [
            'id_dosen' => 63,
            'id_matkul' => [2852, 2852],
        ]);

        /** @var Factory $factory */
        $factory = Container::getInstance()->make('validator');
        $validator = $factory->make($request->all(), $request->rules());

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('id_matkul.0', $validator->errors()->toArray());
    }
}
