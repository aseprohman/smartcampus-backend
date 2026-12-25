<?php

namespace Tests\Feature\PMB;

use App\Modules\PMB\Presentation\Http\Controllers\Register\CalonController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class RegisterCalonRouteContractTest extends TestCase
{
    public function test_biodata_ortu_route_reuses_calon_update_permission(): void
    {
        $route = Route::getRoutes()->getByName('pmb.register.calon.biodata-ortu.store');

        self::assertNotNull($route);
        self::assertSame('api/pmb/register/calon/{calonId}/biodata-ortu', $route->uri());
        self::assertSame(CalonController::class, $route->getControllerClass());
        self::assertContains('auth:api', $route->gatherMiddleware());
        self::assertContains('permission:pmb.register.calon.update', $route->gatherMiddleware());
    }
}
