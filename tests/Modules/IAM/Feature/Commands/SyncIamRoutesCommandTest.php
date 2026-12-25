<?php

namespace Tests\Modules\IAM\Feature\Commands;

use App\Core\Infrastructure\Eloquent\SystemFeature;
use App\Core\Infrastructure\Eloquent\SystemModule;
use App\Modules\HR\Presentation\Http\Controllers\Master\JabatanController;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Presentation\Http\Controllers\UserController;
use App\Modules\IAM\Presentation\Http\Controllers\Web\WebLoginController;
use Illuminate\Support\Facades\Route;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class SyncIamRoutesCommandTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('api')
            ->get('api/testing/routes-sync/protected', static fn () => response()->json(['ok' => true]))
            ->name('testing.routes-sync.protected')
            ->middleware('permission:testing.routes_sync.protected');

        Route::middleware('api')
            ->get('api/testing/routes-sync/public', static fn () => response()->json(['ok' => true]))
            ->name('testing.routes-sync.public');

        Route::middleware('api')
            ->get('api/catalog/routes-sync/public', static fn () => response()->json(['ok' => true]))
            ->name('catalog.routes-sync.public');

        Route::middleware('web')
            ->get('testing/routes-sync/iam-web-feature', WebLoginController::class.'@showLoginForm')
            ->name('testing.routes-sync.iam-web-feature');

        $this->ensureFeatureCatalogRow(
            module: 'IAM',
            feature: 'IAM',
            controllerClass: UserController::class,
        );
        $this->ensureFeatureCatalogRow(
            module: 'HR',
            feature: 'Master',
            controllerClass: JabatanController::class,
        );
    }

    public function test_command_syncs_real_router_routes_into_iam_routes_only(): void
    {
        IamRoutesPermissions::query()->delete();

        $this->artisan('iam:routes:sync')
            ->assertSuccessful();

        $protectedRoute = IamRoutes::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/testing/routes-sync/protected')
            ->first();

        $publicRoute = IamRoutes::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/testing/routes-sync/public')
            ->first();

        self::assertNotNull($protectedRoute);
        self::assertSame('testing', $protectedRoute->module);
        self::assertSame('testing.routes-sync.protected', $protectedRoute->route_name);
        self::assertSame('testing.routes_sync.protected', $protectedRoute->label);

        self::assertNotNull($publicRoute);
        self::assertSame('testing', $publicRoute->module);
        self::assertSame('testing.routes-sync.public', $publicRoute->route_name);
        self::assertSame('testing.routes-sync.public', $publicRoute->label);

        $iamRootRoute = IamRoutes::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/iam/users')
            ->first();

        $hrFeatureRoute = IamRoutes::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/hr/master/jabatan')
            ->first();

        $iamRootFeature = SystemFeature::query()->where('features_folder', 'IAM.IAM')->first();
        $hrMasterFeature = SystemFeature::query()->where('features_folder', 'HR.Master')->first();

        self::assertNotNull($iamRootRoute);
        self::assertNotNull($iamRootFeature);
        self::assertSame((int) $iamRootFeature->getKey(), (int) $iamRootRoute->id_system_features);

        self::assertNotNull($hrFeatureRoute);
        self::assertNotNull($hrMasterFeature);
        self::assertSame((int) $hrMasterFeature->getKey(), (int) $hrFeatureRoute->id_system_features);

        self::assertSame(0, IamRoutesPermissions::query()->count());
    }

    public function test_command_updates_changed_rows_and_deletes_stale_routes(): void
    {
        $staleRoute = IamRoutes::query()->create([
            'method' => 'DELETE',
            'uri_pattern' => 'api/testing/routes-sync/stale',
            'permission_code' => 'testing.routes-sync.stale',
        ]);

        IamRoutes::query()->updateOrCreate(
            [
                'method' => 'GET',
                'uri_pattern' => 'api/testing/routes-sync/public',
            ],
            [
                'permission_code' => 'legacy.routes-sync.public',
            ]
        );

        $this->artisan('iam:routes:sync')
            ->assertSuccessful();

        $updatedRoute = IamRoutes::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/testing/routes-sync/public')
            ->first();

        self::assertNotNull($updatedRoute);
        self::assertSame('testing', $updatedRoute->module);
        self::assertSame('testing.routes-sync.public', $updatedRoute->route_name);
        self::assertNull(IamRoutes::query()->find($staleRoute->getKey()));

        $iamRootFeature = SystemFeature::query()->where('features_folder', 'IAM.IAM')->first();
        self::assertNotNull($iamRootFeature);

        IamRoutes::query()->updateOrCreate(
            [
                'method' => 'GET',
                'uri_pattern' => 'api/iam/users',
            ],
            [
                'permission_code' => 'legacy.iam-root-feature',
                'id_system_features' => null,
            ]
        );

        $this->artisan('iam:routes:sync')
            ->assertSuccessful();

        $updatedFeatureRoute = IamRoutes::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/iam/users')
            ->first();

        self::assertNotNull($updatedFeatureRoute);
        self::assertSame((int) $iamRootFeature->getKey(), (int) $updatedFeatureRoute->id_system_features);
    }

    public function test_command_deletes_stale_routes_that_still_have_route_permission_bindings(): void
    {
        $permission = new IamPermissions();
        $permission->name = 'Testing Routes Sync Stale';
        $permission->code = 'testing.routes_sync.stale';
        $permission->status = 'active';
        $permission->is_system = false;
        $permission->is_assignable = true;
        $permission->metadata = [];
        $permission->save();

        $staleRoute = IamRoutes::query()->create([
            'method' => 'DELETE',
            'uri_pattern' => 'api/testing/routes-sync/stale-bound',
            'permission_code' => 'testing.routes_sync.stale',
        ]);

        $routePermission = IamRoutesPermissions::query()->create([
            'id_iam_routes' => $staleRoute->getKey(),
            'id_iam_permissions' => $permission->getKey(),
            'permission_code' => 'testing.routes_sync.stale',
        ]);

        $this->artisan('iam:routes:sync')
            ->assertSuccessful();

        self::assertNull(IamRoutes::query()->find($staleRoute->getKey()));
        self::assertNull(IamRoutesPermissions::query()->find($routePermission->getKey()));
    }

    public function test_command_can_sync_one_module_scope_only(): void
    {
        IamRoutes::query()->create([
            'method' => 'GET',
            'uri_pattern' => 'api/catalog/routes-sync/stale',
            'permission_code' => 'catalog.routes-sync.stale',
        ]);

        IamRoutes::query()->create([
            'method' => 'GET',
            'uri_pattern' => 'api/testing/routes-sync/stale',
            'permission_code' => 'testing.routes-sync.stale',
        ]);

        $this->artisan('iam:routes:sync', [
            'module' => 'testing',
        ])
            ->expectsOutputToContain('"module":"testing"')
            ->assertSuccessful();

        self::assertNull(IamRoutes::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/testing/routes-sync/stale')
            ->first());
        self::assertNotNull(IamRoutes::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/catalog/routes-sync/stale')
            ->first());
    }

    public function test_command_keeps_id_system_features_null_when_controller_subfeature_is_not_in_catalog(): void
    {
        $this->artisan('iam:routes:sync')
            ->assertSuccessful();

        $unmappedRoute = IamRoutes::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'testing/routes-sync/iam-web-feature')
            ->first();

        self::assertNotNull($unmappedRoute);
        self::assertNull($unmappedRoute->id_system_features);
    }

    private function ensureFeatureCatalogRow(string $module, string $feature, string $controllerClass): void
    {
        $moduleModel = SystemModule::query()->firstOrCreate(
            ['module' => $module],
            [
                'namespace' => 'App\\Modules\\'.$module,
                'description' => $module,
                'is_system' => false,
                'is_active' => true,
            ]
        );

        $featureKey = $module.'.'.$feature;
        $namespace = $feature === $module
            ? 'App\\Modules\\'.$module.'\\Presentation\\Routes'
            : 'App\\Modules\\'.$module.'\\Presentation\\Routes\\'.$feature;

        $featureModel = SystemFeature::query()->firstOrCreate(
            [
                'id_system_modules' => $moduleModel->getKey(),
                'features_folder' => $featureKey,
            ],
            [
                'namespace' => $namespace,
                'description' => [],
                'is_system' => false,
                'is_active' => true,
            ]
        );

        $description = is_array($featureModel->description) ? $featureModel->description : [];
        $description[$controllerClass] = $description[$controllerClass] ?? 'Testing feature catalog';
        ksort($description);

        if ($description !== (is_array($featureModel->description) ? $featureModel->description : [])) {
            $featureModel->description = $description;
            $featureModel->save();
        }
    }
}
