<?php

namespace Tests\Unit;

use App\Modules\Keuangan\Presentation\Http\Requests\Beasiswa\IndexMBeasiswaRequest;
use Illuminate\Container\Container;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class IndexMBeasiswaRequestTest extends TestCase
{
    public function test_it_accepts_true_boolean_search_query_and_maps_it_to_filters(): void
    {
        $request = $this->validateRequest([
            'search_is_all_komponen' => 'true',
        ]);

        self::assertTrue($request->validated('search_is_all_komponen'));
        self::assertSame(
            ['is_all_komponen' => ['search' => true]],
            $request->toData()->filters,
        );
    }

    public function test_it_accepts_false_boolean_search_query_and_maps_it_to_filters(): void
    {
        $request = $this->validateRequest([
            'search_is_all_komponen' => 'false',
        ]);

        self::assertFalse($request->validated('search_is_all_komponen'));
        self::assertSame(
            ['is_all_komponen' => ['search' => false]],
            $request->toData()->filters,
        );
    }

    public function test_it_keeps_invalid_boolean_query_as_validation_error(): void
    {
        $this->expectException(ValidationException::class);

        $this->validateRequest([
            'search_is_all_komponen' => 'not-a-boolean',
        ]);
    }

    private function validateRequest(array $input): IndexMBeasiswaRequest
    {
        $request = IndexMBeasiswaRequest::create('/', 'GET', $input);

        $prepare = \Closure::bind(function (): void {
            $this->prepareForValidation();
        }, $request, $request);
        $prepare();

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
