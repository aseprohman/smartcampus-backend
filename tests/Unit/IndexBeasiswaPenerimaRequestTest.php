<?php

namespace Tests\Unit;

use App\Modules\Keuangan\Presentation\Http\Requests\Beasiswa\IndexBeasiswaPenerimaRequest;
use Illuminate\Container\Container;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class IndexBeasiswaPenerimaRequestTest extends TestCase
{
    public function test_it_accepts_nested_search_alias_and_maps_it_to_filters(): void
    {
        $request = $this->validateRequest([
            'search_mahasiswa_account_prodi' => 'Teknik',
        ]);

        self::assertSame(
            ['mahasiswa_account_prodi' => ['search' => 'Teknik']],
            $request->toData()->filters,
        );
    }

    public function test_it_accepts_nested_search_alias_for_mahasiswa_account_name(): void
    {
        $request = $this->validateRequest([
            'search_mahasiswaAccount' => 'zahra',
        ]);

        self::assertSame(
            ['mahasiswaAccount' => ['search' => 'zahra']],
            $request->toData()->filters,
        );
    }

    private function validateRequest(array $input): IndexBeasiswaPenerimaRequest
    {
        $request = IndexBeasiswaPenerimaRequest::create('/', 'GET', $input);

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
