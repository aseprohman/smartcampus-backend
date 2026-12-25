<?php

namespace Tests\Feature\Akademik\Kurikulum;

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\AnalyticsController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class KurikulumAnalyticsContractTest extends TestCase
{
    public function test_overview_route_uses_authentication_and_kurikulum_summary_permission(): void
    {
        $route = Route::getRoutes()->getByName('akademik.kurikulum.analytics.overview');

        self::assertNotNull($route);
        self::assertSame('api/akademik/kurikulum/analytics/overview', $route->uri());
        self::assertSame(AnalyticsController::class, $route->getControllerClass());
        self::assertContains('auth:api', $route->gatherMiddleware());
        self::assertContains('permission:akademik.kurikulum.summary_obe', $route->gatherMiddleware());
    }
}
