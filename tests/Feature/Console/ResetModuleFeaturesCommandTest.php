<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\Scaffolding\ModuleFeatureResetter;
use App\Core\Infrastructure\Eloquent\SystemFeature;
use App\Core\Infrastructure\Eloquent\SystemModule;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class ResetModuleFeaturesCommandTest extends TestCase
{
    private string $databasePath;

    protected function setUp(): void
    {
        parent::setUp();

        $path = tempnam('/tmp', 'reset-module-features-');
        if ($path === false) {
            throw new \RuntimeException('Unable to create temporary SQLite database for reset feature tests.');
        }

        $this->databasePath = $path;

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', $this->databasePath);
        config()->set('database.connections.sqlite.foreign_key_constraints', true);

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('system_modules', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('module', 100)->unique();
            $table->string('namespace', 255)->nullable();
            $table->json('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('active_until')->nullable();
            $table->timestamp('deactivate_from')->nullable();
            $table->timestamps();
        });

        Schema::create('system_features', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_system_modules');
            $table->string('features_folder', 50);
            $table->string('namespace', 255)->nullable();
            $table->json('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('active_until')->nullable();
            $table->timestamp('deactivate_from')->nullable();
            $table->timestamps();
        });

        Schema::create('iam_permissions', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_system_modules')->nullable();
            $table->unsignedInteger('id_system_features')->nullable();
            $table->string('module', 100)->nullable();
            $table->string('category', 100)->nullable();
            $table->string('status', 50)->default('active');
            $table->boolean('is_assignable')->default(true);
            $table->boolean('is_generated')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('iam_routes', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('method', 20)->nullable();
            $table->string('uri_pattern')->nullable();
            $table->string('permission_code')->nullable();
            $table->string('module', 100)->nullable();
            $table->boolean('is_protected')->default(true);
            $table->timestamps();
        });

        Schema::create('iam_routes_permissions', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_iam_routes');
            $table->unsignedInteger('id_iam_permissions');
            $table->timestamps();

            $table->foreign('id_iam_routes', 'test_iam_routes_permissions_route_fk')
                ->references('id')->on('iam_routes')
                ->restrictOnDelete();
            $table->foreign('id_iam_permissions', 'test_iam_routes_permissions_permission_fk')
                ->references('id')->on('iam_permissions')
                ->restrictOnDelete();
        });
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');

        if (isset($this->databasePath) && file_exists($this->databasePath)) {
            unlink($this->databasePath);
        }

        parent::tearDown();
    }

    public function test_command_resets_feature_folder_and_cleans_wiring_and_catalog(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-reset-features-command-'.bin2hex(random_bytes(6));
        $this->seedKeuanganDashboardFeature($filesystem, $basePath);

        $module = SystemModule::query()->create([
            'module' => 'Keuangan',
            'namespace' => 'App\\Modules\\Keuangan',
            'is_system' => false,
            'is_active' => true,
        ]);

        $feature = SystemFeature::query()->create([
            'id_system_modules' => $module->getKey(),
            'features_folder' => 'Keuangan.Dashboard',
            'namespace' => 'App\\Modules\\Keuangan\\Presentation\\Routes\\Dashboard',
            'description' => [],
            'is_system' => false,
            'is_active' => true,
        ]);

        IamPermissions::query()->create([
            'id_system_modules' => $module->getKey(),
            'id_system_features' => $feature->getKey(),
            'module' => 'Keuangan',
            'category' => 'Keuangan.Dashboard',
            'status' => 'active',
            'is_assignable' => true,
            'is_generated' => true,
        ]);

        $this->app->bind(ModuleFeatureResetter::class, static fn () => new ModuleFeatureResetter(
            files: $filesystem,
            basePath: $basePath,
        ));

        $this->artisan('core:module:reset-features', [
            'target' => 'Keuangan/Dashboard',
        ])
            ->expectsOutputToContain('Feature reset completed.')
            ->assertExitCode(0);

        self::assertFileDoesNotExist($basePath.'/app/Modules/Keuangan/Presentation/Routes/Dashboard/Charts.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Keuangan/Presentation/Http/Controllers/Dashboard/ChartsController.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Keuangan/Domain/Policies/Dashboard/ChartsPolicy.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Keuangan/Infrastructure/Eloquent/Dashboard/VwSumBiayaSemester.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Keuangan/Application/Queries/Dashboard/GetVwSumBiayaSemesterReadModelQuery.php');
        self::assertStringNotContainsString("require __DIR__.'/Dashboard/Charts.php';", $filesystem->get($basePath.'/app/Modules/Keuangan/Presentation/Routes/api.php'));

        $providerContents = $filesystem->get($basePath.'/app/Modules/Keuangan/Infrastructure/KeuanganServiceProvider.php');
        self::assertStringNotContainsString('use App\\Modules\\Keuangan\\Domain\\Policies\\Dashboard\\ChartsPolicy;', $providerContents);
        self::assertStringNotContainsString('use App\\Modules\\Keuangan\\Infrastructure\\Eloquent\\Dashboard\\VwSumBiayaSemester;', $providerContents);
        self::assertStringNotContainsString('VwSumBiayaSemester::class => ChartsPolicy::class,', $providerContents);
        self::assertStringContainsString('SomeOtherModel::class => SomeOtherPolicy::class,', $providerContents);

        self::assertNull(SystemFeature::query()->where('features_folder', 'Keuangan.Dashboard')->first());
        self::assertSame(0, IamPermissions::withTrashed()->where('id_system_features', $feature->getKey())->count());
    }

    public function test_command_supports_dry_run_without_removing_files_or_catalog_rows(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-reset-features-command-dry-run-'.bin2hex(random_bytes(6));
        $this->seedKeuanganDashboardFeature($filesystem, $basePath);

        $module = SystemModule::query()->create([
            'module' => 'Keuangan',
            'namespace' => 'App\\Modules\\Keuangan',
            'is_system' => false,
            'is_active' => true,
        ]);

        $feature = SystemFeature::query()->create([
            'id_system_modules' => $module->getKey(),
            'features_folder' => 'Keuangan.Dashboard',
            'namespace' => 'App\\Modules\\Keuangan\\Presentation\\Routes\\Dashboard',
            'description' => [],
            'is_system' => false,
            'is_active' => true,
        ]);

        IamPermissions::query()->create([
            'id_system_modules' => $module->getKey(),
            'id_system_features' => $feature->getKey(),
            'module' => 'Keuangan',
            'category' => 'Keuangan.Dashboard',
            'status' => 'active',
            'is_assignable' => true,
            'is_generated' => true,
        ]);

        $this->app->bind(ModuleFeatureResetter::class, static fn () => new ModuleFeatureResetter(
            files: $filesystem,
            basePath: $basePath,
        ));

        $this->artisan('core:module:reset-features', [
            'target' => 'Keuangan/Dashboard',
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('Feature reset completed.')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Keuangan/Presentation/Routes/Dashboard/Charts.php');
        self::assertNotNull(SystemFeature::query()->where('features_folder', 'Keuangan.Dashboard')->first());
        self::assertSame(1, IamPermissions::query()->where('id_system_features', $feature->getKey())->count());
    }

    public function test_command_also_force_deletes_soft_deleted_permissions_before_removing_feature(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-reset-features-command-soft-deleted-'.bin2hex(random_bytes(6));
        $this->seedKeuanganDashboardFeature($filesystem, $basePath);

        $module = SystemModule::query()->create([
            'module' => 'Keuangan',
            'namespace' => 'App\\Modules\\Keuangan',
            'is_system' => false,
            'is_active' => true,
        ]);

        $feature = SystemFeature::query()->create([
            'id_system_modules' => $module->getKey(),
            'features_folder' => 'Keuangan.Dashboard',
            'namespace' => 'App\\Modules\\Keuangan\\Presentation\\Routes\\Dashboard',
            'description' => [],
            'is_system' => false,
            'is_active' => true,
        ]);

        $permission = IamPermissions::query()->create([
            'id_system_modules' => $module->getKey(),
            'id_system_features' => $feature->getKey(),
            'module' => 'Keuangan',
            'category' => 'Keuangan.Dashboard',
            'status' => 'active',
            'is_assignable' => true,
            'is_generated' => true,
        ]);
        $permission->delete();

        $this->app->bind(ModuleFeatureResetter::class, static fn () => new ModuleFeatureResetter(
            files: $filesystem,
            basePath: $basePath,
        ));

        $this->artisan('core:module:reset-features', [
            'target' => 'Keuangan/Dashboard',
        ])
            ->expectsOutputToContain('Feature reset completed.')
            ->assertExitCode(0);

        self::assertNull(SystemFeature::query()->where('id', $feature->getKey())->first());
        self::assertSame(0, IamPermissions::withTrashed()->where('id', $permission->getKey())->count());
    }

    public function test_command_removes_route_permission_dependencies_before_force_deleting_permissions(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-reset-features-command-route-deps-'.bin2hex(random_bytes(6));
        $this->seedKeuanganDashboardFeature($filesystem, $basePath);

        $module = SystemModule::query()->create([
            'module' => 'Keuangan',
            'namespace' => 'App\\Modules\\Keuangan',
            'is_system' => false,
            'is_active' => true,
        ]);

        $feature = SystemFeature::query()->create([
            'id_system_modules' => $module->getKey(),
            'features_folder' => 'Keuangan.Dashboard',
            'namespace' => 'App\\Modules\\Keuangan\\Presentation\\Routes\\Dashboard',
            'description' => [],
            'is_system' => false,
            'is_active' => true,
        ]);

        $permission = IamPermissions::query()->create([
            'id_system_modules' => $module->getKey(),
            'id_system_features' => $feature->getKey(),
            'module' => 'Keuangan',
            'category' => 'Keuangan.Dashboard',
            'status' => 'active',
            'is_assignable' => true,
            'is_generated' => true,
        ]);

        $routeId = DB::table('iam_routes')->insertGetId([
            'method' => 'GET',
            'uri_pattern' => 'api/keuangan/dashboard/chart-biaya-semester',
            'permission_code' => 'keuangan.dashboard.view',
            'module' => 'Keuangan',
            'is_protected' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('iam_routes_permissions')->insert([
            'id_iam_routes' => $routeId,
            'id_iam_permissions' => $permission->getKey(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->app->bind(ModuleFeatureResetter::class, static fn () => new ModuleFeatureResetter(
            files: $filesystem,
            basePath: $basePath,
        ));

        $this->artisan('core:module:reset-features', [
            'target' => 'Keuangan/Dashboard',
        ])
            ->expectsOutputToContain('Feature reset completed.')
            ->assertExitCode(0);

        self::assertSame(0, DB::table('iam_routes_permissions')->count());
        self::assertSame(0, DB::table('iam_routes')->count());
        self::assertSame(0, IamPermissions::withTrashed()->where('id', $permission->getKey())->count());
    }

    public function test_command_fails_for_invalid_target_format(): void
    {
        $this->artisan('core:module:reset-features', [
            'target' => 'Keuangan',
        ])
            ->expectsOutputToContain('Target harus berformat Module/Folder, mis. Keuangan/Dashboard.')
            ->assertExitCode(1);
    }

    public function test_command_fails_when_module_does_not_exist(): void
    {
        $this->artisan('core:module:reset-features', [
            'target' => 'TidakAda/Dashboard',
        ])
            ->expectsOutputToContain('Module [TidakAda] tidak ditemukan.')
            ->assertExitCode(1);
    }

    public function test_command_fails_when_feature_folder_does_not_exist(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-reset-features-command-missing-folder-'.bin2hex(random_bytes(6));
        $this->seedEmptyKeuanganModule($filesystem, $basePath);

        $this->app->bind(ModuleFeatureResetter::class, static fn () => new ModuleFeatureResetter(
            files: $filesystem,
            basePath: $basePath,
        ));

        $this->artisan('core:module:reset-features', [
            'target' => 'Keuangan/Dashboard',
        ])
            ->expectsOutputToContain('Folder feature [Dashboard] tidak ditemukan di modul [Keuangan].')
            ->assertExitCode(1);
    }

    private function seedKeuanganDashboardFeature(Filesystem $filesystem, string $basePath): void
    {
        $moduleBase = $basePath.'/app/Modules/Keuangan';
        $files = [
            $moduleBase.'/Presentation/Routes/api.php' => <<<'PHP'
<?php

use Illuminate\Support\Facades\Route;

Route::prefix('api/keuangan')
    ->name('keuangan.')
    ->middleware(['api'])
    ->group(function (): void {
        Route::middleware(['auth:api'])->group(function (): void {
            require __DIR__.'/Dashboard/Charts.php';
            require __DIR__.'/Seting/Biaya.php';
        });
    });
PHP,
            $moduleBase.'/Presentation/Routes/Dashboard/Charts.php' => <<<'PHP'
<?php

use App\Modules\Keuangan\Presentation\Http\Controllers\Dashboard\ChartsController;
use Illuminate\Support\Facades\Route;

Route::prefix('dashboard')
    ->name('dashboard.')
    ->controller(ChartsController::class)
    ->group(function (): void {
        // <readmodel-block table=vw_sum_biaya_semester action=chartBiayaSemester>
        Route::get('chart-biaya-semester', 'chartBiayaSemester');
        // </readmodel-block>
    });
PHP,
            $moduleBase.'/Presentation/Http/Controllers/Dashboard/ChartsController.php' => <<<'PHP'
<?php

namespace App\Modules\Keuangan\Presentation\Http\Controllers\Dashboard;

final class ChartsController
{
}
PHP,
            $moduleBase.'/Presentation/Http/Requests/Dashboard/ChartBiayaSemesterRequest.php' => "<?php\n",
            $moduleBase.'/Presentation/Http/Resources/Dashboard/VwSumBiayaSemesterResource.php' => "<?php\n",
            $moduleBase.'/Domain/Policies/Dashboard/ChartsPolicy.php' => <<<'PHP'
<?php

namespace App\Modules\Keuangan\Domain\Policies\Dashboard;

final class ChartsPolicy
{
}
PHP,
            $moduleBase.'/Infrastructure/Eloquent/Dashboard/VwSumBiayaSemester.php' => "<?php\n",
            $moduleBase.'/Application/Queries/Dashboard/GetVwSumBiayaSemesterReadModelQuery.php' => "<?php\n",
            $moduleBase.'/Infrastructure/KeuanganServiceProvider.php' => <<<'PHP'
<?php

namespace App\Modules\Keuangan\Infrastructure;

use App\Modules\Keuangan\Domain\Policies\Dashboard\ChartsPolicy;
use App\Modules\Keuangan\Domain\Policies\Seting\SomeOtherPolicy;
use App\Modules\Keuangan\Infrastructure\Eloquent\Dashboard\VwSumBiayaSemester;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\SomeOtherModel;
use Illuminate\Support\ServiceProvider;

final class KeuanganServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->registerPolicies();
    }

    private function registerPolicies(): void
    {
        $policies = [
            VwSumBiayaSemester::class => ChartsPolicy::class,
            SomeOtherModel::class => SomeOtherPolicy::class,
        ];
    }
}
PHP,
        ];

        foreach ($files as $path => $contents) {
            $filesystem->ensureDirectoryExists(dirname($path));
            $filesystem->put($path, $contents);
        }
    }

    private function seedEmptyKeuanganModule(Filesystem $filesystem, string $basePath): void
    {
        $moduleBase = $basePath.'/app/Modules/Keuangan';
        $filesystem->ensureDirectoryExists($moduleBase.'/Presentation/Routes');
        $filesystem->ensureDirectoryExists($moduleBase.'/Presentation/Http/Controllers');
        $filesystem->ensureDirectoryExists($moduleBase.'/Infrastructure');
        $filesystem->put($moduleBase.'/Presentation/Routes/api.php', "<?php\n");
        $filesystem->put($moduleBase.'/Infrastructure/KeuanganServiceProvider.php', "<?php\n");
    }
}
