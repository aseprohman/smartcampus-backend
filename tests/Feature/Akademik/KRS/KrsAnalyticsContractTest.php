<?php

namespace Tests\Feature\Akademik\KRS;

use App\Modules\Akademik\Infrastructure\Eloquent\KRS\VwMonitoringKrsMahasiswaAktif;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\VwResumeKrsSemester;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\VwResumeStudiAngkatan;
use App\Modules\Akademik\Presentation\Http\Requests\KRS\KrsAnalyticsRequest;
use App\Modules\Akademik\Presentation\Http\Resources\KRS\MonitoringKrsResource;
use App\Modules\Akademik\Presentation\Http\Resources\KRS\ResumeKrsSemesterResource;
use App\Modules\Akademik\Presentation\Http\Resources\KRS\ResumeStudiAngkatanResource;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class KrsAnalyticsContractTest extends TestCase
{
    public function test_filters_and_pagination_are_whitelisted(): void
    {
        $rules = (new KrsAnalyticsRequest)->rules();

        foreach (['search_id_prodi', 'search_id_periode_masuk', 'search_id_prodi_kelas', 'search_nim', 'search_nama', 'page', 'per_page'] as $key) {
            self::assertArrayHasKey($key, $rules);
        }
    }

    public function test_routes_use_specific_read_permissions(): void
    {
        $routes = collect(Route::getRoutes())->keyBy(fn ($route) => $route->uri());

        self::assertContains('permission:akademik.krs.monitoring', $routes['api/akademik/krs/monitoring']->gatherMiddleware());
        self::assertContains('permission:akademik.krs.kontrak_mahasiswa', $routes['api/akademik/krs/kontrak-mahasiswa']->gatherMiddleware());
        self::assertContains('permission:akademik.krs.resume', $routes['api/akademik/krs/resume']->gatherMiddleware());
    }

    public function test_legacy_monitoring_view_migration_keeps_logical_semester_history(): void
    {
        $migration = file_get_contents(
            base_path('app/Modules/Akademik/Infrastructure/Migrations/KRS/2026_08_01_110000_replace_vw_monitoring_krs_source.php'),
        );
        self::assertIsString($migration);
        $upDefinition = strstr($migration, 'public function down', true);

        self::assertIsString($upDefinition);
        self::assertStringContainsString('FROM mahasiswa m', $upDefinition);
        self::assertStringContainsString("jenis IN ('GANJIL', 'GENAP')", $upDefinition);
        self::assertStringContainsString('FROM krs_mahasiswa kh', $upDefinition);
        self::assertStringContainsString('kth.tahun_1 = sg.tahun_1', $upDefinition);
        self::assertStringContainsString('<= (sa.tahun_1', $upDefinition);
        self::assertStringContainsString('current_krs.id_tahun_akademik = sa.id', $upDefinition);
        self::assertStringContainsString('m.id_status_mahasiswa BETWEEN 7 AND 11', $upDefinition);
    }

    public function test_monitoring_resource_uses_mahasiswa_aktif_view_contract(): void
    {
        $model = new VwMonitoringKrsMahasiswaAktif([
            'id_mahasiswa' => 10,
            'nim' => 'A001',
            'nama' => 'Mahasiswa Aktif',
            'status_krs' => null,
            'sudah_ikut_krs_semester_aktif' => false,
            'tidak_ikut_krs_semester_aktif' => true,
            'jumlah_tidak_ikut_krs' => 3,
        ]);

        $payload = (new MonitoringKrsResource($model))->toArray(request());

        self::assertSame('vw_monitoring_krs_mahasiswa_aktif', $model->getTable());
        self::assertSame('tidak_krs', $payload['status_krs']);
        self::assertTrue($payload['tidak_ikut_krs_semester_aktif']);
        self::assertSame(3, $payload['jumlah_tidak_ikut_krs']);
        self::assertArrayNotHasKey('jml_tidak_ikut_krs', $payload);
    }

    public function test_kontrak_mahasiswa_uses_resume_krs_semester_contract(): void
    {
        $model = new VwResumeKrsSemester([
            'id_krs_mahasiswa' => 51,
            'id_mahasiswa' => 10,
            'nim' => 'A001',
            'nama' => 'Mahasiswa Aktif',
            'prodi' => 'Sistem Informasi',
            'tahun_akademik' => '2026/2027 GANJIL',
            'jumlah_mk_diajukan' => 6,
            'jumlah_mk_approve' => 5,
            'jumlah_sks_diajukan' => 18,
            'jumlah_sks_approve' => 15,
            'persentase_mk_approve' => 83.33,
        ]);

        $payload = (new ResumeKrsSemesterResource($model))->toArray(request());

        self::assertSame('vw_resume_krs_semester', $model->getTable());
        self::assertSame(51, $payload['id_krs_mahasiswa']);
        self::assertSame(6, $payload['jumlah_mk_diajukan']);
        self::assertSame(83.33, $payload['persentase_mk_approve']);
        self::assertArrayNotHasKey('jumlah_matkul', $payload);
    }

    public function test_resume_uses_studi_angkatan_contract_with_composite_identity(): void
    {
        $model = new VwResumeStudiAngkatan([
            'id_prodi' => 4,
            'kode_prodi' => 'SI',
            'prodi' => 'Sistem Informasi',
            'id_periode_masuk' => 20251,
            'tahun_angkatan' => 2025,
            'angkatan' => '2025/2026',
            'id_prodi_kelas' => null,
            'jumlah_mahasiswa' => 100,
            'jumlah_aktif' => 80,
            'jumlah_nonaktif' => 10,
            'jumlah_lulus' => 15,
            'jumlah_keluar' => 5,
            'persentase_aktif' => 80,
            'persentase_nonaktif' => 10,
        ]);

        $payload = (new ResumeStudiAngkatanResource($model))->toArray(request());

        self::assertSame('vw_resume_studi_angkatan', $model->getTable());
        self::assertSame('4-20251-0', $payload['id']);
        self::assertSame(80, $payload['jumlah_aktif']);
        self::assertSame(80.0, $payload['persentase_aktif']);
        self::assertSame(10, $payload['jumlah_nonaktif']);
        self::assertSame(10.0, $payload['persentase_nonaktif']);
        self::assertArrayNotHasKey('jumlah_ambil_krs', $payload);
    }

    public function test_resume_read_model_migration_defines_both_new_views(): void
    {
        $migration = file_get_contents(
            base_path('app/Modules/Akademik/Infrastructure/Migrations/KRS/2026_08_01_140000_create_krs_resume_read_models.php'),
        );

        self::assertIsString($migration);
        self::assertStringContainsString('CREATE OR REPLACE VIEW vw_resume_krs_semester', $migration);
        self::assertStringContainsString('CREATE OR REPLACE VIEW vw_resume_studi_angkatan', $migration);
        self::assertStringContainsString('m.id_status_mahasiswa BETWEEN 7 AND 11', $migration);
    }

    public function test_resume_status_group_migration_defines_active_and_nonactive_metrics(): void
    {
        $migration = file_get_contents(
            base_path('app/Modules/Akademik/Infrastructure/Migrations/KRS/2026_08_01_160000_replace_vw_resume_studi_angkatan_status_groups.php'),
        );

        self::assertIsString($migration);
        self::assertStringContainsString('m.id_status_mahasiswa BETWEEN 8 AND 11', $migration);
        self::assertStringContainsString('m.id_status_mahasiswa = 7', $migration);
        self::assertStringContainsString('AS jumlah_nonaktif', $migration);
        self::assertStringContainsString('AS persentase_nonaktif', $migration);
    }
}
