<?php

namespace Tests\Unit;

use App\Modules\Keuangan\Presentation\Http\Requests\Beasiswa\StoreBeasiswaPenerimaRequest;
use Illuminate\Container\Container;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class StoreBeasiswaPenerimaRequestTest extends TestCase
{
    public function test_it_keeps_single_payload_backward_compatible(): void
    {
        $request = $this->validateRequest([
            'id_beasiswa' => 1,
            'id_mahasiswa_account' => 10,
            'id_tahun_akademik' => 1,
            'jml_beasiswa' => 100000,
        ]);

        self::assertFalse($request->isBulkPayload());
        self::assertSame(1, $request->toData()->attributes['id_beasiswa']);
    }

    public function test_it_accepts_shared_payload_with_mahasiswa_account_array(): void
    {
        $request = $this->validateRequest([
            'id_beasiswa' => 1,
            'id_tahun_akademik' => 5,
            'id_mahasiswa_account' => [10, 20],
            'jml_beasiswa' => 100000,
        ]);

        self::assertTrue($request->isBulkPayload());
        self::assertCount(2, $request->toCollectionData());
        self::assertSame(1, $request->toCollectionData()[0]->attributes['id_beasiswa']);
        self::assertSame(10, $request->toCollectionData()[0]->attributes['id_mahasiswa_account']);
        self::assertSame(20, $request->toCollectionData()[1]->attributes['id_mahasiswa_account']);
    }

    public function test_it_rejects_legacy_root_multi_array_payload(): void
    {
        $this->expectException(ValidationException::class);

        $this->validateRequest([
            [
                'id_beasiswa' => 1,
                'id_mahasiswa_account' => 10,
                'id_tahun_akademik' => 1,
                'jml_beasiswa' => 100000,
            ],
            [
                'id_beasiswa' => 1,
                'id_mahasiswa_account' => 20,
                'id_tahun_akademik' => 1,
                'jml_beasiswa' => 200000,
            ],
        ]);
    }

    private function validateRequest(array $input): StoreBeasiswaPenerimaRequest
    {
        $request = array_is_list($input)
            ? StoreBeasiswaPenerimaRequest::create(
                '/',
                'POST',
                [],
                [],
                [],
                ['CONTENT_TYPE' => 'application/json'],
                json_encode($input, JSON_THROW_ON_ERROR),
            )
            : StoreBeasiswaPenerimaRequest::create('/', 'POST', $input);

        $prepare = \Closure::bind(function (): void {
            $this->prepareForValidation();
        }, $request, $request);
        $prepare();

        /** @var Factory $factory */
        $factory = Container::getInstance()->make('validator');
        $validator = $factory->make($request->all(), $request->rules());

        if (method_exists($request, 'withValidator')) {
            $request->withValidator($validator);
        }

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $request->setValidator($validator);

        return $request;
    }
}
