<?php

namespace Tests\Feature\Akademik;

use App\Modules\Akademik\Presentation\Http\Controllers\Penilaian\SummaryController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class PenilaianDashboardRouteContractTest extends TestCase
{
    public function test_dashboard_route_enforces_authentication_and_summary_permission(): void
    {
        $route = Route::getRoutes()->getByName('akademik.penilaian.dashboard');

        self::assertNotNull($route);
        self::assertSame('api/akademik/penilaian/dashboard', $route->uri());
        self::assertSame(SummaryController::class, $route->getControllerClass());
        self::assertContains('auth:api', $route->gatherMiddleware());
        self::assertContains(
            'permission:akademik.penilaian.summary_kelas',
            $route->gatherMiddleware(),
        );
    }

    public function test_dashboard_section_route_enforces_authentication_and_summary_permission(): void
    {
        $route = Route::getRoutes()->getByName('akademik.penilaian.dashboard.section');

        self::assertNotNull($route);
        self::assertSame('api/akademik/penilaian/dashboard/{section}', $route->uri());
        self::assertSame(SummaryController::class, $route->getControllerClass());
        self::assertContains('auth:api', $route->gatherMiddleware());
        self::assertContains(
            'permission:akademik.penilaian.summary_kelas',
            $route->gatherMiddleware(),
        );
    }
}
