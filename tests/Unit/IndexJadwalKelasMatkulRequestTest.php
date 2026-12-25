<?php

namespace Tests\Unit;

use App\Modules\Akademik\Domain\Support\Jadwal\JadwalKelasMatkulSearchCatalog;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\IndexJadwalKelasMatkulRequest;
use Illuminate\Container\Container;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class IndexJadwalKelasMatkulRequestTest extends TestCase
{
    public function test_custom_search_catalog_maps_aliases_to_requested_relation_fields(): void
    {
        $map = JadwalKelasMatkulSearchCatalog::searchableMap();

        self::assertSame('matkul.kode', $map['kode_mk']['target']);
        self::assertSame('matkul.nama_matkul_ind', $map['nama_mk']['target']);
        self::assertSame('jadwalKelasDosen.dosen.hrBiodata.nama_lengkap', $map['dosen']['target']);
    }

    public function test_it_maps_custom_relation_search_parameters_to_catalog_filters(): void
    {
        $request = $this->validateRequest([
            'search_kode_mk' => 'AA',
            'search_nama_mk' => 'Sistem Informasi',
            'search_dosen' => 'Asep',
        ]);

        self::assertSame([
            'kode_mk' => ['search' => 'AA'],
            'nama_mk' => ['search' => 'Sistem Informasi'],
            'dosen' => ['search' => 'Asep'],
        ], $request->toData()->filters);
    }

    public function test_it_maps_the_schedule_scope_search_parameters_to_exact_catalog_filters(): void
    {
        $request = $this->validateRequest([
            'search_id_prodi' => 29,
            'search_id_tahun_akademik' => 55,
            'search_id_prodi_kelas' => 2,
        ]);

        self::assertSame([
            'id_prodi' => ['search' => 29],
            'id_prodi_kelas' => ['search' => 2],
            'id_tahun_akademik' => ['search' => 55],
        ], $request->toData()->filters);
    }

    private function validateRequest(array $input): IndexJadwalKelasMatkulRequest
    {
        $request = IndexJadwalKelasMatkulRequest::create('/', 'GET', $input);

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
