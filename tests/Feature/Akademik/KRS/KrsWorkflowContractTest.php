<?php

namespace Tests\Feature\Akademik\KRS;

use App\Modules\Akademik\Presentation\Http\Requests\KRS\BulkRegisterKrsRequest;
use App\Modules\Akademik\Presentation\Http\Requests\KRS\ChangeKrsStatusRequest;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class KrsWorkflowContractTest extends TestCase
{
    public function test_bulk_request_requires_distinct_student_and_schedule_arrays(): void
    {
        $rules = (new BulkRegisterKrsRequest)->rules();

        self::assertContains('array', $rules['id_mahasiswa']);
        self::assertContains('distinct', $rules['id_mahasiswa.*']);
        self::assertContains('array', $rules['id_jadwal_kelas_matkul']);
        self::assertContains('distinct', $rules['id_jadwal_kelas_matkul.*']);
    }

    public function test_status_request_requires_notes(): void
    {
        $rules = (new ChangeKrsStatusRequest)->rules();

        self::assertContains('required', $rules['notes']);
        self::assertContains('max:300', $rules['notes']);
    }

    public function test_krs_workflow_routes_have_specific_permissions(): void
    {
        $routes = collect(Route::getRoutes())->keyBy(fn ($route) => $route->uri());

        self::assertContains('permission:akademik.krs.register_bulk', $routes['api/akademik/krs/register-bulk']->gatherMiddleware());
        self::assertContains('permission:akademik.krs.status_registrasi.approve', $routes['api/akademik/krs/status-registrasi/{krsMahasiswaId}/approve']->gatherMiddleware());
        self::assertContains('permission:akademik.krs.matkul.reject', $routes['api/akademik/krs/{krsMahasiswaId}/matkul/{krsMahasiswaMatkulId}/reject']->gatherMiddleware());
    }
}
