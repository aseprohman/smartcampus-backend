<?php

namespace Tests\Modules\IAM\Feature\Commands;

use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class SyncAllRoutePermissionsCommandTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('api')
            ->get('api/testing/global-sync-permissions', static fn () => response()->json(['ok' => true]))
            ->name('testing.global-sync-permissions')
            ->middleware('permission:testing.global_sync.index');

        Route::middleware('api')
            ->get('api/catalog/global-sync-permissions', static fn () => response()->json(['ok' => true]))
            ->name('catalog.global-sync-permissions')
            ->middleware('permission:catalog.global_sync.index');

        Route::middleware('api')
            ->get('api/testing/public-sync-routes', static fn () => response()->json(['ok' => true]))
            ->name('testing.public-sync-routes');
    }

    public function test_command_syncs_non_iam_route_permission_into_permission_catalog(): void
    {
        IamPermissions::query()->where('code', 'testing.global_sync.index')->delete();
        IamRoutesPermissions::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/testing/global-sync-permissions')
            ->delete();

        $this->artisan('iam:sync-route-permissions', [
            '--replace-existing' => '0',
        ])
            ->expectsOutputToContain('created_permission_count')
            ->assertSuccessful();

        $permission = IamPermissions::query()->where('code', 'testing.global_sync.index')->first();

        self::assertNotNull($permission);
        self::assertSame('testing.global_sync.index', (string) $permission->code);

        $routePermission = IamRoutesPermissions::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/testing/global-sync-permissions')
            ->first();

        self::assertNotNull($routePermission);
        self::assertSame((int) $permission->getKey(), (int) $routePermission->id_iam_permissions);
        self::assertSame('testing.global_sync.index', $routePermission->permission_code);
    }

    public function test_command_can_sync_route_permissions_for_one_module_without_deleting_other_modules(): void
    {
        IamPermissions::query()->whereIn('code', [
            'testing.global_sync.index',
            'catalog.global_sync.index',
            'testing.legacy.index',
            'catalog.legacy.index',
        ])->delete();

        IamRoutesPermissions::query()->whereIn('uri_pattern', [
            'api/testing/global-sync-permissions',
            'api/catalog/global-sync-permissions',
            'api/testing/legacy',
            'api/catalog/legacy',
        ])->delete();

        $staleTestingPermission = $this->createPermission('testing.legacy.index');
        $catalogLegacyPermission = $this->createPermission('catalog.legacy.index');

        $testingLegacyRoute = IamRoutes::query()->updateOrCreate(
            [
                'method' => 'GET',
                'uri_pattern' => 'api/testing/legacy',
            ],
            [
                'permission_code' => 'testing.legacy.index',
            ]
        );
        $catalogLegacyRoute = IamRoutes::query()->updateOrCreate(
            [
                'method' => 'GET',
                'uri_pattern' => 'api/catalog/legacy',
            ],
            [
                'permission_code' => 'catalog.legacy.index',
            ]
        );

        IamRoutesPermissions::query()->create([
            'id_iam_routes' => $testingLegacyRoute->getKey(),
            'permission_code' => 'testing.legacy.index',
            'id_iam_permissions' => $staleTestingPermission->getKey(),
        ]);

        IamRoutesPermissions::query()->create([
            'id_iam_routes' => $catalogLegacyRoute->getKey(),
            'permission_code' => 'catalog.legacy.index',
            'id_iam_permissions' => $catalogLegacyPermission->getKey(),
        ]);

        $this->artisan('iam:sync-route-permissions', [
            'module' => 'testing',
            '--replace-existing' => '1',
        ])
            ->expectsOutputToContain('"module":"testing"')
            ->assertSuccessful();

        $testingPermission = IamPermissions::query()->where('code', 'testing.global_sync.index')->first();
        $catalogPermission = IamPermissions::query()->where('code', 'catalog.global_sync.index')->first();

        self::assertNotNull($testingPermission);
        self::assertNull($catalogPermission);

        self::assertNotNull(IamRoutesPermissions::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/testing/global-sync-permissions')
            ->where('id_iam_permissions', (int) $testingPermission?->getKey())
            ->first());
        self::assertNull(IamRoutesPermissions::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/testing/legacy')
            ->first());
        self::assertNotNull(IamRoutesPermissions::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/catalog/legacy')
            ->where('id_iam_permissions', (int) $catalogLegacyPermission->getKey())
            ->first());
        self::assertNull(IamRoutesPermissions::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/catalog/global-sync-permissions')
            ->first());
    }

    public function test_command_syncs_public_route_into_iam_routes_without_route_permission_binding(): void
    {
        IamRoutes::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/testing/public-sync-routes')
            ->delete();
        IamRoutesPermissions::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/testing/public-sync-routes')
            ->delete();

        $this->artisan('iam:sync-route-permissions', [
            '--replace-existing' => '1',
        ])
            ->expectsOutputToContain('"public_routes_count"')
            ->assertSuccessful();

        $iamRoute = IamRoutes::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/testing/public-sync-routes')
            ->first();

        self::assertNotNull($iamRoute);
        self::assertFalse((bool) $iamRoute->is_protected);
        self::assertSame('testing', $iamRoute->module);
        self::assertNull(IamRoutesPermissions::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/testing/public-sync-routes')
            ->first());
    }

    public function test_command_deletes_stale_manual_routes_that_do_not_exist_in_router(): void
    {
        $staleRoute = IamRoutes::query()->updateOrCreate(
            [
                'method' => 'TEST',
                'uri_pattern' => '__tests__/permissions/testing/manual-stale',
            ],
            [
                'module' => 'testing',
                'route_name' => null,
                'is_protected' => true,
                'permission_code' => 'testing.manual_stale',
            ]
        );

        $this->artisan('iam:sync-route-permissions', [
            'module' => 'testing',
            '--replace-existing' => '1',
        ])->assertSuccessful();

        self::assertNull(IamRoutes::query()->find($staleRoute->getKey()));
    }

    private function createPermission(string $code): IamPermissions
    {
        $permission = new IamPermissions();
        $permission->name = Str::headline(str_replace('.', ' ', $code));
        $permission->code = $code;
        $permission->status = 'active';
        $permission->is_system = false;
        $permission->is_assignable = true;
        $permission->metadata = [];
        $permission->save();

        $routePermission = new IamRoutesPermissions();
        $routePermission->id_iam_routes = $this->createRoute($code)->getKey();
        $routePermission->permission_code = $code;
        $routePermission->id_iam_permissions = $permission->getKey();
        $routePermission->save();

        return $permission;
    }

    private function createRoute(string $code): \App\Modules\IAM\Infrastructure\Eloquent\IamRoutes
    {
        return \App\Modules\IAM\Infrastructure\Eloquent\IamRoutes::query()->updateOrCreate(
            [
                'method' => 'TEST',
                'uri_pattern' => '__tests__/permissions/'.str_replace('.', '/', $code),
            ],
            [
                'module' => explode('.', $code)[0] ?? 'iam',
                'route_name' => null,
                'is_protected' => true,
                'permission_code' => $code,
            ]
        );
    }
}
