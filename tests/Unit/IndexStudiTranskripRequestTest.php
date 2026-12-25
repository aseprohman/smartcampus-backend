<?php

namespace Tests\Unit;

use App\Modules\Akademik\Domain\Support\Penilaian\StudiTranskripSearchCatalog;
use App\Modules\Akademik\Domain\Support\Penilaian\StudiTranskripSortCatalog;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\IndexStudiTranskripRequest;
use Illuminate\Container\Container;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class IndexStudiTranskripRequestTest extends TestCase
{
    public function test_it_maps_mahasiswa_search_parameters_to_relation_filters(): void
    {
        $request = $this->validateRequest([
            'search_id_prodi' => 23,
            'search_id_periode_masuk' => 55,
            'search_nim' => '9384932',
            'search_nama' => 'Chandra',
            'search_nomor_ijasah' => 'IJZ-2026-001',
            'search_nomor_transkrip' => 'TRX-2026-001',
        ]);

        self::assertSame([
            'nomor_ijasah' => ['search' => 'IJZ-2026-001'],
            'nomor_transkrip' => ['search' => 'TRX-2026-001'],
            'id_prodi' => ['search' => 23],
            'id_periode_masuk' => ['search' => 55],
            'nim' => ['search' => '9384932'],
            'nama' => ['search' => 'Chandra'],
        ], $request->toData()->filters);
    }

    public function test_search_catalog_targets_mahasiswa_relation_fields(): void
    {
        $map = StudiTranskripSearchCatalog::searchableMap();

        self::assertSame('mahasiswa.id_prodi', $map['id_prodi']['target']);
        self::assertSame('mahasiswa.id_periode_masuk', $map['id_periode_masuk']['target']);
        self::assertSame('mahasiswa.nim', $map['nim']['target']);
        self::assertSame('mahasiswa.hrBiodata.nama_lengkap', $map['nama']['target']);
        self::assertSame('nomor_ijasah', $map['nomor_ijasah']['target']);
        self::assertSame('nomor_transkrip', $map['nomor_transkrip']['target']);
        self::assertSame('exact', $map['id_prodi']['mode']);
        self::assertSame('exact', $map['id_periode_masuk']['mode']);
        self::assertSame('text', $map['nim']['mode']);
        self::assertSame('text', $map['nama']['mode']);
        self::assertSame('text', $map['nomor_ijasah']['mode']);
        self::assertSame('text', $map['nomor_transkrip']['mode']);
    }

    public function test_it_accepts_grid_sort_aliases_for_mahasiswa_fields(): void
    {
        $prodiRequest = $this->validateRequest([
            'sort_by' => 'id_prodi_mahasiswa',
            'sort_order' => 'asc',
        ]);
        $mahasiswaRequest = $this->validateRequest([
            'sort_by' => 'mahasiswa',
            'sort_order' => 'asc',
        ]);

        self::assertSame('id_prodi_mahasiswa', $prodiRequest->toData()->sortBy);
        self::assertSame('asc', $prodiRequest->toData()->sortDirection);
        self::assertSame('mahasiswa', $mahasiswaRequest->toData()->sortBy);
        self::assertSame('asc', $mahasiswaRequest->toData()->sortDirection);
    }

    public function test_sort_catalog_targets_mahasiswa_relation_fields(): void
    {
        $map = StudiTranskripSortCatalog::sortableMap();

        self::assertSame('mahasiswa.id_prodi', $map['id_prodi_mahasiswa']);
        self::assertSame('mahasiswa.nim', $map['mahasiswa']);
    }

    private function validateRequest(array $input): IndexStudiTranskripRequest
    {
        $request = IndexStudiTranskripRequest::create('/', 'GET', $input);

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
