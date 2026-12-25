<?php

namespace Tests\Modules\IAM\Feature\Commands;

use App\Core\Infrastructure\Eloquent\SystemFeature;
use App\Core\Infrastructure\Eloquent\SystemModule;
use App\Modules\IAM\Application\Services\IamPermissionSyncService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Illuminate\Support\Facades\Route;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class SyncIamPermissionsCommandTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureSystemCatalog('Testing', 'Testing');
        $this->ensureSystemCatalog('Testing', 'Legacy');

        Route::middleware('api')
            ->get('api/testing/permission-sync', static fn () => response()->json(['ok' => true]))
            ->name('testing.permission-sync.index')
            ->middleware('permission:testing.permission_sync.index');

        Route::middleware('api')
            ->get('api/testing/permission-sync/{id}', static fn () => response()->json(['ok' => true]))
            ->name('testing.permission-sync.show')
            ->middleware('permission:testing.permission_sync.show');

        Route::middleware('api')
            ->post('api/testing/permission-sync', static fn () => response()->json(['ok' => true]))
            ->name('testing.permission-sync.store')
            ->middleware('permission:testing.permission_sync.store');

        Route::middleware('api')
            ->delete('api/testing/permission-sync/{id}', static fn () => response()->json(['ok' => true]))
            ->name('testing.permission-sync.destroy')
            ->middleware('permission:testing.permission_sync.destroy');

        Route::middleware('api')
            ->get('api/testing/permission-sync/report', static fn () => response()->json(['ok' => true]))
            ->name('testing.permission-sync.report')
            ->middleware('permission:testing.permission_sync.report');

        Route::middleware('api')
            ->post('api/testing/permission-sync/{id}/activate', static fn () => response()->json(['ok' => true]))
            ->name('testing.permission-sync.activate')
            ->middleware('permission:testing.permission_sync.activate');

        Route::middleware('api')
            ->get('api/missing/permission-sync', static fn () => response()->json(['ok' => true]))
            ->name('missing.permission-sync.index')
            ->middleware('permission:missing.permission_sync.index');
    }

    public function test_command_resynchronizes_generated_permissions_from_protected_routes(): void
    {
        $testingModule = SystemModule::query()->where('module', 'Testing')->firstOrFail();
        $testingFeature = SystemFeature::query()
            ->where('id_system_modules', $testingModule->getKey())
            ->where('features_folder', 'Testing.Testing')
            ->firstOrFail();
        $legacyFeature = SystemFeature::query()
            ->where('id_system_modules', $testingModule->getKey())
            ->where('features_folder', 'Testing.Legacy')
            ->firstOrFail();

        $manualPermission = new IamPermissions;
        $manualPermission->name = 'manual testing permission';
        $manualPermission->description = 'manual';
        $manualPermission->id_system_modules = $testingModule->getKey();
        $manualPermission->id_system_features = $testingFeature->getKey();
        $manualPermission->status = 'active';
        $manualPermission->is_system = false;
        $manualPermission->is_assignable = true;
        $manualPermission->metadata = ['legacy_code' => 'testing.manual.permission'];
        $manualPermission->save();

        $staleGenerated = new IamPermissions;
        $staleGenerated->name = 'stale generated';
        $staleGenerated->description = 'stale generated';
        $staleGenerated->id_system_modules = $testingModule->getKey();
        $staleGenerated->id_system_features = $legacyFeature->getKey();
        $staleGenerated->status = 'active';
        $staleGenerated->is_system = false;
        $staleGenerated->is_assignable = true;
        $staleGenerated->is_generated = true;
        $staleGenerated->metadata = [
            'managed_by' => 'iam_permissions_sync',
            'group_kind' => 'view',
            'legacy_code' => 'testing.legacy.view',
        ];
        $staleGenerated->save();

        $this->artisan('iam:permissions:sync')
            ->expectsOutputToContain('groups_created')
            ->assertSuccessful();

        $viewPermission = IamPermissions::query()
            ->where('is_generated', true)
            ->where('id_system_modules', $testingModule->getKey())
            ->where('id_system_features', $testingFeature->getKey())
            ->where('name', 'lihat data modul Testing fitur Testing')
            ->first();

        $editPermission = IamPermissions::query()
            ->where('is_generated', true)
            ->where('id_system_modules', $testingModule->getKey())
            ->where('id_system_features', $testingFeature->getKey())
            ->where('name', 'ubah data modul Testing fitur Testing')
            ->first();

        self::assertNotNull($viewPermission);
        self::assertNotNull($editPermission);
        self::assertTrue((bool) $viewPermission->is_generated);
        self::assertSame('view', data_get($viewPermission->metadata, 'group_kind'));
        self::assertSame('edit', data_get($editPermission->metadata, 'group_kind'));
        self::assertSame('testing.testing.view', (string) $viewPermission->code);
        self::assertSame('testing.testing.edit', (string) $editPermission->code);
        self::assertSame(2, IamPermissions::query()
            ->where('is_generated', true)
            ->where('id_system_modules', $testingModule->getKey())
            ->where('id_system_features', $testingFeature->getKey())
            ->count());

        $indexRoute = IamRoutes::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/testing/permission-sync')
            ->first();
        $destroyRoute = IamRoutes::query()
            ->where('method', 'DELETE')
            ->where('uri_pattern', 'api/testing/permission-sync/{id}')
            ->first();

        self::assertNotNull($indexRoute);
        self::assertNotNull($destroyRoute);
        self::assertNotNull(IamRoutesPermissions::query()
            ->where('id_iam_routes', $indexRoute->getKey())
            ->where('id_iam_permissions', $viewPermission->getKey())
            ->first());
        self::assertNotNull(IamRoutesPermissions::query()
            ->where('id_iam_routes', $destroyRoute->getKey())
            ->where('id_iam_permissions', $editPermission->getKey())
            ->first());

        self::assertNotNull(IamPermissions::query()->find($manualPermission->getKey()));
        self::assertNull(IamPermissions::query()->find($staleGenerated->getKey()));
    }

    public function test_service_reports_mapping_missing_and_keeps_processing_other_routes(): void
    {
        $summary = app(IamPermissionSyncService::class)->sync();

        self::assertGreaterThan(0, $summary['routes_scanned']);
        self::assertGreaterThan(0, $summary['mapping_missing']);
        self::assertGreaterThanOrEqual(2, $summary['groups_created'] + $summary['groups_updated'] + $summary['groups_unchanged']);
        self::assertNull(IamPermissions::query()->where('code', 'missing.missing.view')->first());
    }

    public function test_sync_preserves_manual_context_permission_route_override(): void
    {
        $service = app(IamPermissionSyncService::class);
        $service->sync();

        $module = SystemModule::query()->where('module', 'Testing')->firstOrFail();
        $feature = SystemFeature::query()
            ->where('id_system_modules', $module->getKey())
            ->where('features_folder', 'Testing.Testing')
            ->firstOrFail();
        $route = IamRoutes::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/testing/permission-sync')
            ->firstOrFail();

        $manualPermission = IamPermissions::query()->create([
            'name' => 'manual contextual learner permission',
            'description' => 'manual contextual learner permission',
            'id_system_modules' => $module->getKey(),
            'id_system_features' => $feature->getKey(),
            'status' => 'active',
            'is_system' => false,
            'is_assignable' => true,
            'is_generated' => false,
            'metadata' => [
                'managed_by' => 'manual_context_permission',
                'context' => 'learner',
                'legacy_code' => 'testing.learner.self_service',
            ],
        ]);

        IamRoutesPermissions::query()
            ->where('id_iam_routes', $route->getKey())
            ->update(['id_iam_permissions' => $manualPermission->getKey()]);

        $service->sync();

        self::assertSame(1, IamRoutesPermissions::query()->where('id_iam_routes', $route->getKey())->count());
        self::assertTrue(IamRoutesPermissions::query()
            ->where('id_iam_routes', $route->getKey())
            ->where('id_iam_permissions', $manualPermission->getKey())
            ->exists());
    }

    private function ensureSystemCatalog(string $moduleName, string $featureName): void
    {
        $module = SystemModule::query()->firstOrCreate(
            ['module' => $moduleName],
            [
                'namespace' => 'App\\Modules\\'.$moduleName,
                'description' => null,
                'is_system' => false,
                'is_active' => true,
            ]
        );

        SystemFeature::query()->firstOrCreate(
            [
                'id_system_modules' => $module->getKey(),
                'features_folder' => $moduleName.'.'.$featureName,
            ],
            [
                'namespace' => 'App\\Modules\\'.$moduleName.'\\Presentation\\Routes',
                'description' => [],
                'is_system' => false,
                'is_active' => true,
            ]
        );
    }
}
