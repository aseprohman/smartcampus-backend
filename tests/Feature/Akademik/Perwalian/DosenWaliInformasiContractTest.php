<?php

namespace Tests\Feature\Akademik\Perwalian;

use App\Modules\Akademik\Infrastructure\Eloquent\Perwalian\VwDosenWaliInformasi;
use App\Modules\Akademik\Presentation\Http\Requests\Perwalian\DosenRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Perwalian\VwDosenWaliInformasiResource;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class DosenWaliInformasiContractTest extends TestCase
{
    public function test_readonly_endpoint_uses_specific_permission(): void
    {
        $route = collect(Route::getRoutes())->first(
            fn ($route): bool => $route->uri() === 'api/akademik/perwalian/dosen',
        );

        self::assertNotNull($route);
        self::assertContains('permission:akademik.perwalian.dosen', $route->gatherMiddleware());
    }

    public function test_request_whitelists_sidebar_search_and_pagination(): void
    {
        $rules = (new DosenRequest)->rules();

        foreach (['search', 'search_nama_dosen', 'search_nidn', 'sort_by', 'page', 'per_page'] as $key) {
            self::assertArrayHasKey($key, $rules);
        }
    }

    public function test_resource_exposes_profile_and_grouped_students_without_raw_relation(): void
    {
        $model = new VwDosenWaliInformasi([
            'id' => 7,
            'id_dosen' => 7,
            'nama_dosen' => 'Dosen Wali',
            'jumlah_perwalian' => 2,
            'jumlah_program_studi' => 1,
            'program_studi' => [[
                'id_prodi' => 3,
                'kode_prodi' => 'SI',
                'nama_prodi' => 'Sistem Informasi',
                'jumlah_mahasiswa' => 2,
                'mahasiswa' => [
                    ['id_mahasiswa' => 11, 'nim' => 'A001', 'nama_mahasiswa' => 'Mahasiswa Satu'],
                    ['id_mahasiswa' => 12, 'nim' => 'A002', 'nama_mahasiswa' => 'Mahasiswa Dua'],
                ],
            ]],
        ]);
        $photo = new File;
        $photo->setAttribute('id', 99);
        $model->setRelation('photo', $photo);

        $payload = (new VwDosenWaliInformasiResource($model))->toArray(request());

        self::assertSame(2, $payload['jumlah_perwalian']);
        self::assertSame('Sistem Informasi', $payload['program_studi'][0]['nama_prodi']);
        self::assertCount(2, $payload['program_studi'][0]['mahasiswa']);
        self::assertStringStartsWith('/api/shared/preview/', (string) $payload['photo_url']);
        self::assertArrayNotHasKey('photo', $payload);
    }

    public function test_migration_uses_current_mahasiswa_advisor_as_source(): void
    {
        $migration = file_get_contents(base_path(
            'app/Modules/Akademik/Infrastructure/Migrations/Perwalian/2026_08_01_190000_create_vw_dosen_wali_informasi.php',
        ));

        self::assertIsString($migration);
        self::assertStringContainsString('m.id_dosen_wali AS id_dosen', $migration);
        self::assertStringContainsString('JSONB_AGG', $migration);
        self::assertStringContainsString("'mahasiswa', pw.mahasiswa", $migration);
    }
}
