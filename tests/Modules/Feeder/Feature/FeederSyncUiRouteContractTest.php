<?php

namespace Tests\Modules\Feeder\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class FeederSyncUiRouteContractTest extends TestCase
{
    public function test_sync_routes_enforce_expected_permissions(): void
    {
        $expected = [
            'feeder.sync-services.index' => 'permission:feeder.sync.view',
            'feeder.sync-runs.index' => 'permission:feeder.sync.view',
            'feeder.sync-runs.store' => 'permission:feeder.sync.execute',
            'feeder.sync-runs.show' => 'permission:feeder.sync.view',
            'feeder.sync-runs.items.apply' => 'permission:feeder.sync.apply',
            'feeder.sync-runs.items.retry' => 'permission:feeder.sync.execute',
            'feeder.sync-runs.items.errors' => 'permission:feeder.sync.view',
            'feeder.configuration.show' => 'permission:feeder.sync.view',
            'feeder.configuration.update' => 'permission:feeder.sync.execute',
            'feeder.configuration.services.index' => 'permission:feeder.sync.view',
            'feeder.configuration.services.test' => 'permission:feeder.sync.execute',
        ];

        foreach ($expected as $name => $permission) {
            $route = Route::getRoutes()->getByName($name);

            self::assertNotNull($route, "Route {$name} was not registered.");
            self::assertContains($permission, $route->gatherMiddleware());
            self::assertContains('auth:api', $route->gatherMiddleware());
        }
    }
}
