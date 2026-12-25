<?php

namespace Tests\Feature\Keuangan;

use App\Modules\Keuangan\Presentation\Http\Controllers\Report\KeuanganAnalyticsController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class KeuanganAnalyticsRouteContractTest extends TestCase
{
    public function test_overview_route_enforces_authentication_and_finance_report_permission(): void
    {
        $route = Route::getRoutes()->getByName('keuangan.analytics.overview');

        self::assertNotNull($route);
        self::assertSame(
            'api/keuangan/analytics/overview',
            $route->uri(),
        );
        self::assertSame(KeuanganAnalyticsController::class, $route->getControllerClass());
        self::assertContains('auth:api', $route->gatherMiddleware());
        self::assertContains(
            'permission:keuangan.report.sumary_tahunan_prodi',
            $route->gatherMiddleware(),
        );
    }

    public function test_overview_section_route_enforces_authentication_and_finance_report_permission(): void
    {
        $route = Route::getRoutes()->getByName('keuangan.analytics.overview.section');

        self::assertNotNull($route);
        self::assertSame(
            'api/keuangan/analytics/overview/{section}',
            $route->uri(),
        );
        self::assertSame(KeuanganAnalyticsController::class, $route->getControllerClass());
        self::assertContains('auth:api', $route->gatherMiddleware());
        self::assertContains(
            'permission:keuangan.report.sumary_tahunan_prodi',
            $route->gatherMiddleware(),
        );
    }
}
