<?php

namespace Tests\Unit\Akademik\Penilaian;

use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\BulkSaveKelasNilaiCpmkCplRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\BulkSaveKelasNilaiRequest;
use PHPUnit\Framework\TestCase;

final class KelasNilaiContractTest extends TestCase
{
    public function test_nilai_request_exposes_bulk_editable_fields(): void
    {
        $rules = (new BulkSaveKelasNilaiRequest)->rules();

        self::assertArrayHasKey('items', $rules);
        self::assertArrayHasKey('items.*.id_krs_mahasiswa_matkul', $rules);
        self::assertArrayHasKey('items.*.nilai', $rules);
        self::assertArrayHasKey('items.*.bobot', $rules);
        self::assertArrayHasKey('items.*.grade', $rules);
        self::assertArrayHasKey('items.*.is_lulus', $rules);
        self::assertArrayHasKey('items.*.is_publish', $rules);
        self::assertArrayHasKey('items.*.is_final', $rules);
        self::assertContains('between:0,100', $rules['items.*.nilai']);
        self::assertContains('between:0,4', $rules['items.*.bobot']);
    }

    public function test_cpmk_cpl_request_requires_student_mapping_and_score(): void
    {
        $rules = (new BulkSaveKelasNilaiCpmkCplRequest)->rules();

        self::assertArrayHasKey('items.*.id_mahasiswa', $rules);
        self::assertArrayHasKey('items.*.id_obe_cpmk_cpl', $rules);
        self::assertArrayHasKey('items.*.nilai', $rules);
        self::assertArrayHasKey('items.*.is_final', $rules);
    }

    public function test_summary_routes_expose_detail_and_two_scoped_bulk_mutations(): void
    {
        $routes = file_get_contents(
            dirname(__DIR__, 4).'/app/Modules/Akademik/Presentation/Routes/Penilaian/Summary.php',
        );

        self::assertIsString($routes);
        self::assertStringContainsString(
            "summary-kelas/{jadwalKelasMatkulId}', 'kelasNilaiWorkspace",
            $routes,
        );
        self::assertStringContainsString(
            "summary-kelas/{jadwalKelasMatkulId}/nilai/bulk', 'bulkSaveKelasNilai",
            $routes,
        );
        self::assertStringContainsString(
            "summary-kelas/{jadwalKelasMatkulId}/nilai-cpmk-cpl/bulk', 'bulkSaveKelasNilaiCpmkCpl",
            $routes,
        );
        self::assertSame(2, substr_count($routes, "'iam.active'"));
        self::assertSame(
            2,
            substr_count($routes, "'permission:akademik.penilaian.nilai_matkul.bulk'"),
        );
    }

    public function test_bulk_controller_delegates_authorization_to_scoped_route_permission(): void
    {
        $controller = file_get_contents(
            dirname(__DIR__, 4).'/app/Modules/Akademik/Presentation/Http/Controllers/Penilaian/SummaryController.php',
        );

        self::assertIsString($controller);
        self::assertStringNotContainsString(
            "Gate::authorize('create', MahasiswaNilaiMatkul::class)",
            $controller,
        );
    }
}
