<?php

namespace Tests\Feature\Mahasiswa\Profil;

use App\Modules\Mahasiswa\Domain\Support\Profil\MahasiswaSortCatalog;
use App\Modules\Mahasiswa\Presentation\Http\Requests\Profil\IndexMahasiswaRequest;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class BiodataClassificationContractTest extends TestCase
{
    public function test_status_ids_are_mapped_to_the_existing_status_filter(): void
    {
        $request = IndexMahasiswaRequest::create(
            '/api/mahasiswa/profil/biodata',
            'GET',
            ['status_ids' => [13, 15, 20, 22, 23]],
        );
        $request->setContainer($this->app);
        $request->setRedirector($this->app->make(Redirector::class));
        $request->validateResolved();

        self::assertSame(
            [13, 15, 20, 22, 23],
            $request->toData()->filters['id_status_mahasiswa'],
        );
    }

    public function test_status_ids_reject_non_integer_values(): void
    {
        $request = IndexMahasiswaRequest::create(
            '/api/mahasiswa/profil/biodata',
            'GET',
            ['status_ids' => ['invalid']],
        );
        $request->setContainer($this->app);
        $request->setRedirector($this->app->make(Redirector::class));

        $this->expectException(ValidationException::class);

        $request->validateResolved();
    }

    public function test_repository_only_applies_the_legacy_scope_without_an_explicit_status_filter(): void
    {
        $repository = file_get_contents(
            app_path('Modules/Mahasiswa/Application/Repositories/Profil/EloquentMahasiswaRepository.php'),
        );

        self::assertIsString($repository);
        self::assertStringContainsString(
            "if (! array_key_exists('id_status_mahasiswa', \$filters))",
            $repository,
        );
        self::assertStringContainsString(
            "whereIn('id_status_mahasiswa', [7, 8, 9, 10, 11])",
            $repository,
        );
    }

    public function test_detail_query_eager_loads_readable_profile_relations(): void
    {
        $query = file_get_contents(
            app_path('Modules/Mahasiswa/Application/Queries/Profil/GetMahasiswaDetailQuery.php'),
        );

        self::assertIsString($query);
        self::assertStringContainsString("'dosenWali.hrBiodata'", $query);
        self::assertStringContainsString("'hrBiodata.refAgama'", $query);
        self::assertStringContainsString("'hrBiodata.refJenisIdentitas'", $query);
    }

    public function test_readable_grid_fields_sort_by_real_relation_columns(): void
    {
        $sortableMap = MahasiswaSortCatalog::sortableMap();

        self::assertSame('prodi.prodi', $sortableMap['prodi.prodi']);
        self::assertSame('hrBiodata.nama_lengkap', $sortableMap['hrBiodata.nama_lengkap']);
        self::assertSame('periodeMasuk.tahun_1', $sortableMap['periodeMasuk.angkatan']);
        self::assertSame('prodiKelas.kelas', $sortableMap['prodiKelas.label']);
    }
}
