<?php

namespace Tests\Unit;

use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexObeCpmkCplRequest;
use Illuminate\Container\Container;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class IndexObeCpmkCplRequestTest extends TestCase
{
    public function test_it_maps_id_kurikulum_to_index_filters(): void
    {
        $request = $this->validateRequest([
            'id_kurikulum' => '12',
        ]);

        self::assertSame(
            ['id_kurikulum' => '12'],
            $request->toData()->filters,
        );
    }

    public function test_it_rejects_non_integer_id_kurikulum(): void
    {
        $this->expectException(ValidationException::class);

        $this->validateRequest([
            'id_kurikulum' => 'invalid',
        ]);
    }

    private function validateRequest(array $input): IndexObeCpmkCplRequest
    {
        $request = IndexObeCpmkCplRequest::create('/', 'GET', $input);

        /** @var Factory $factory */
        $factory = Container::getInstance()->make('validator');
        $validator = $factory->make($request->all(), $request->rules());

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $request->setValidator($validator);

        return $request;
    }
}
