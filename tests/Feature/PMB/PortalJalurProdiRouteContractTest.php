<?php

namespace Tests\Feature\PMB;

use App\Modules\PMB\Presentation\Http\Controllers\Portal\JalurProdiController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class PortalJalurProdiRouteContractTest extends TestCase
{
    public function test_clone_route_uses_dedicated_permission(): void
    {
        $route = Route::getRoutes()->getByName('pmb.portal.jalur-prodi.clone');

        self::assertNotNull($route);
        self::assertSame('api/pmb/portal/jalur-prodi/{jalurProdiId}/clone', $route->uri());
        self::assertSame(JalurProdiController::class, $route->getControllerClass());
        self::assertContains('auth:api', $route->gatherMiddleware());
        self::assertContains('permission:pmb.portal.jalur_prodi.clone', $route->gatherMiddleware());
    }
}
