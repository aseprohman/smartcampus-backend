<?php

namespace Tests\Unit;

use Tests\TestCase;

final class BiodataOrtuRouteTest extends TestCase
{
    public function test_store_route_is_protected_by_auth_and_biodata_store_permission(): void
    {
        $route = app('router')->getRoutes()->getByName('hr.profil.biodata-ortu.store');

        self::assertNotNull($route);
        self::assertSame(['POST'], $route->methods());
        self::assertSame('api/hr/profil/biodata-ortu', $route->uri());
        self::assertContains('auth:api', $route->gatherMiddleware());
        self::assertContains('permission:hr.profil.biodata.store', $route->gatherMiddleware());
    }
}
