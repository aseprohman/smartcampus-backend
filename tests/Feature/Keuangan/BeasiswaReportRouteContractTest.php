<?php

namespace Tests\Feature\Keuangan;

use App\Modules\Keuangan\Presentation\Http\Controllers\Beasiswa\Report\BeasiswaReportController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class BeasiswaReportRouteContractTest extends TestCase
{
    public function test_overview_route_is_protected_by_existing_scholarship_read_permission(): void
    {
        $route = Route::getRoutes()->getByName('keuangan.beasiswa.report.overview');

        self::assertNotNull($route);
        self::assertSame('api/keuangan/beasiswa/report/overview', $route->uri());
        self::assertSame(BeasiswaReportController::class, $route->getControllerClass());
        self::assertContains('auth:api', $route->gatherMiddleware());
        self::assertContains('permission:keuangan.beasiswa.penerima.index', $route->gatherMiddleware());
    }
}
