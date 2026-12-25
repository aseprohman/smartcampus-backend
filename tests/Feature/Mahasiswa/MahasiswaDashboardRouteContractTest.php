<?php

namespace Tests\Feature\Mahasiswa;

use App\Modules\Mahasiswa\Presentation\Http\Controllers\Dashboard\MahasiswaDashboardController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class MahasiswaDashboardRouteContractTest extends TestCase
{
    public function test_dashboard_route_enforces_authentication_and_self_dashboard_permission(): void
    {
        $route = Route::getRoutes()->getByName('mahasiswa.me.dashboard.show');

        self::assertNotNull($route);
        self::assertSame('api/mahasiswa/me/dashboard', $route->uri());
        self::assertSame(MahasiswaDashboardController::class, $route->getControllerClass());
        self::assertContains('auth:api', $route->gatherMiddleware());
        self::assertContains('permission:mahasiswa.me.dashboard.show', $route->gatherMiddleware());
    }
}
