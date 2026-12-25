<?php

namespace Tests\Unit;

use App\Modules\Keuangan\Presentation\Http\Requests\Report\SummaryBiayaPerkuliahanAktifRequest;
use Illuminate\Container\Container;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class SummaryBiayaPerkuliahanAktifRequestTest extends TestCase
{
    public function test_it_accepts_nested_search_alias_and_maps_it_to_filters(): void
    {
        $request = $this->validateRequest([
            'search_id_prodi' => '2',
        ]);

        self::assertSame(
            ['search_id_prodi' => ['search' => '2']],
            $request->toCriteria()['filters'],
        );
    }

    private function validateRequest(array $input): SummaryBiayaPerkuliahanAktifRequest
    {
        $request = SummaryBiayaPerkuliahanAktifRequest::create('/', 'GET', $input);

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
