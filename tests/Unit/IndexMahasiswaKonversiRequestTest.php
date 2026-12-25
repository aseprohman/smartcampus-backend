<?php

namespace Tests\Unit;

use App\Modules\Akademik\Domain\Support\Penilaian\MahasiswaKonversiSearchCatalog;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\IndexMahasiswaKonversiRequest;
use Illuminate\Container\Container;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class IndexMahasiswaKonversiRequestTest extends TestCase
{
    public function test_it_maps_mahasiswa_search_parameters_to_relation_filters(): void
    {
        $request = $this->validateRequest([
            'search_id_tahun_akademik' => 52,
            'search_nim' => '87394',
            'search_nama' => 'sdsdl',
            'search_id_prodi' => 4,
        ]);

        self::assertSame([
            'id_tahun_akademik' => ['search' => 52],
            'nim' => ['search' => '87394'],
            'nama' => ['search' => 'sdsdl'],
            'id_prodi' => ['search' => 4],
        ], $request->toData()->filters);
    }

    public function test_search_catalog_targets_mahasiswa_fields(): void
    {
        $map = MahasiswaKonversiSearchCatalog::searchableMap();

        self::assertSame('mahasiswa.nim', $map['nim']['target']);
        self::assertSame('mahasiswa.hrBiodata.nama_lengkap', $map['nama']['target']);
        self::assertSame('mahasiswa.id_prodi', $map['id_prodi']['target']);
        self::assertSame('text', $map['nim']['mode']);
        self::assertSame('text', $map['nama']['mode']);
        self::assertSame('exact', $map['id_prodi']['mode']);
    }

    private function validateRequest(array $input): IndexMahasiswaKonversiRequest
    {
        $request = IndexMahasiswaKonversiRequest::create('/', 'GET', $input);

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
