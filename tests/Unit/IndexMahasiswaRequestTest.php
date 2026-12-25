<?php

namespace Tests\Unit;

use App\Modules\Mahasiswa\Domain\Support\Profil\MahasiswaSearchCatalog;
use App\Modules\Mahasiswa\Presentation\Http\Requests\Profil\IndexMahasiswaRequest;
use Illuminate\Container\Container;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class IndexMahasiswaRequestTest extends TestCase
{
    public function test_it_maps_prodi_kelas_search_to_program_kuliah_relation(): void
    {
        $request = $this->validateRequest([
            'search_id_prodi_kelas' => 8,
        ]);

        self::assertSame(
            [
                'target' => 'programKuliah.id_prodi_kelas',
                'mode' => 'exact',
            ],
            MahasiswaSearchCatalog::searchableMap()['id_prodi_kelas'],
        );
        self::assertSame([
            'id_prodi_kelas' => ['search' => 8],
        ], $request->toData()->filters);
    }

    public function test_it_accepts_direct_prodi_kelas_filter_from_generated_grid(): void
    {
        $request = $this->validateRequest([
            'id_prodi_kelas' => 8,
        ]);

        self::assertSame([
            'id_prodi_kelas' => 8,
        ], $request->toData()->filters);
    }

    private function validateRequest(array $input): IndexMahasiswaRequest
    {
        $request = IndexMahasiswaRequest::create('/', 'GET', $input);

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
