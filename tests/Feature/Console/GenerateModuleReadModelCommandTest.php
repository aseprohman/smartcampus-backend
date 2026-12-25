<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\Scaffolding\ModuleReadModelScaffoldGenerator;
use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Tests\TestCase;

final class GenerateModuleReadModelCommandTest extends TestCase
{
    public function test_command_generates_readmodel_scaffold_with_shared_file_container(): void
    {
        [$filesystem, $basePath, $bootstrapPath] = $this->makeWorkspace('readmodel-generate');

        $generator = $this->makeGenerator($filesystem, $basePath, $bootstrapPath);
        $this->app->bind(ModuleReadModelScaffoldGenerator::class, static fn () => $generator);

        $this->artisan('core:module:readmodel', [
            'module' => 'Keuangan',
            '--table' => 'vw_statistik_mahasiswa',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/statistik-mahasiswa',
        ])
            ->expectsOutputToContain('Readmodel scaffold generation completed.')
            ->assertExitCode(0);

        $routePath = $basePath.'/app/Modules/Keuangan/Presentation/Routes/Dashboard/Charts.php';
        $controllerPath = $basePath.'/app/Modules/Keuangan/Presentation/Http/Controllers/Dashboard/ChartsController.php';
        $policyPath = $basePath.'/app/Modules/Keuangan/Domain/Policies/Dashboard/DashboardChartsPolicy.php';
        $modelPath = $basePath.'/app/Modules/Keuangan/Infrastructure/Eloquent/Dashboard/VwStatistikMahasiswa.php';
        $queryPath = $basePath.'/app/Modules/Keuangan/Application/Queries/Dashboard/GetVwStatistikMahasiswaReadModelQuery.php';
        $searchCatalogPath = $basePath.'/app/Modules/Keuangan/Domain/Support/Dashboard/VwStatistikMahasiswaSearchCatalog.php';
        $sortCatalogPath = $basePath.'/app/Modules/Keuangan/Domain/Support/Dashboard/VwStatistikMahasiswaSortCatalog.php';
        $requestPath = $basePath.'/app/Modules/Keuangan/Presentation/Http/Requests/Dashboard/StatistikMahasiswaRequest.php';
        $resourcePath = $basePath.'/app/Modules/Keuangan/Presentation/Http/Resources/Dashboard/VwStatistikMahasiswaResource.php';
        $providerPath = $basePath.'/app/Modules/Keuangan/Infrastructure/KeuanganServiceProvider.php';

        self::assertFileExists($routePath);
        self::assertFileExists($controllerPath);
        self::assertFileExists($policyPath);
        self::assertFileExists($modelPath);
        self::assertFileExists($queryPath);
        self::assertFileExists($searchCatalogPath);
        self::assertFileExists($sortCatalogPath);
        self::assertFileExists($requestPath);
        self::assertFileExists($resourcePath);
        self::assertFileExists($providerPath);

        $routeContents = $filesystem->get($routePath);
        $controllerContents = $filesystem->get($controllerPath);
        $policyContents = $filesystem->get($policyPath);
        $providerContents = $filesystem->get($providerPath);
        $queryContents = $filesystem->get($queryPath);
        $searchCatalogContents = $filesystem->get($searchCatalogPath);
        $sortCatalogContents = $filesystem->get($sortCatalogPath);
        $requestContents = $filesystem->get($requestPath);
        $apiContents = $filesystem->get($basePath.'/app/Modules/Keuangan/Presentation/Routes/api.php');

        self::assertStringContainsString("Route::prefix('dashboard')", $routeContents);
        self::assertStringContainsString("Route::get('statistik-mahasiswa', 'statistikMahasiswa')", $routeContents);
        self::assertStringContainsString("permission:keuangan.dashboard.statistik_mahasiswa", $routeContents);
        self::assertStringContainsString("use App\\Modules\\Keuangan\\Presentation\\Http\\Requests\\Dashboard\\StatistikMahasiswaRequest;", $controllerContents);
        self::assertStringContainsString("use App\\Modules\\Keuangan\\Application\\Queries\\Dashboard\\GetVwStatistikMahasiswaReadModelQuery;", $controllerContents);
        self::assertStringContainsString("use App\\Modules\\Keuangan\\Infrastructure\\Eloquent\\Dashboard\\VwStatistikMahasiswa;", $controllerContents);
        self::assertStringContainsString("use App\\Modules\\Keuangan\\Presentation\\Http\\Resources\\Dashboard\\VwStatistikMahasiswaResource;", $controllerContents);
        self::assertStringContainsString("public function statistikMahasiswa(", $controllerContents);
        self::assertStringContainsString("        StatistikMahasiswaRequest \$request,", $controllerContents);
        self::assertStringContainsString("        GetVwStatistikMahasiswaReadModelQuery \$query", $controllerContents);
        self::assertStringContainsString("Gate::authorize('statistikMahasiswa', VwStatistikMahasiswa::class);", $controllerContents);
        self::assertStringContainsString("fn (VwStatistikMahasiswa \$model): array => VwStatistikMahasiswaResource::make(\$model)->resolve(\$request),", $controllerContents);
        self::assertStringContainsString('public function statistikMahasiswa(Authenticatable $actor): bool', $policyContents);
        self::assertStringContainsString('use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;', $queryContents);
        self::assertStringContainsString('use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;', $queryContents);
        self::assertStringContainsString('private const SEARCHABLE_MAP = [', $searchCatalogContents);
        self::assertStringContainsString('private const SORTABLE_MAP = [', $sortCatalogContents);
        self::assertStringContainsString('Rule::in(VwStatistikMahasiswaSortCatalog::sortableKeys())', $requestContents);
        self::assertStringContainsString("use App\\Modules\\Keuangan\\Domain\\Policies\\Dashboard\\DashboardChartsPolicy;", $providerContents);
        self::assertStringContainsString("use App\\Modules\\Keuangan\\Infrastructure\\Eloquent\\Dashboard\\VwStatistikMahasiswa;", $providerContents);
        self::assertStringContainsString("VwStatistikMahasiswa::class => DashboardChartsPolicy::class,", $providerContents);
        self::assertStringContainsString("require __DIR__.'/Dashboard/Charts.php';", $apiContents);

        $this->assertPhpLintSuccessful($routePath);
        $this->assertPhpLintSuccessful($controllerPath);
        $this->assertPhpLintSuccessful($policyPath);
        $this->assertPhpLintSuccessful($modelPath);
        $this->assertPhpLintSuccessful($queryPath);
        $this->assertPhpLintSuccessful($searchCatalogPath);
        $this->assertPhpLintSuccessful($sortCatalogPath);
        $this->assertPhpLintSuccessful($requestPath);
        $this->assertPhpLintSuccessful($resourcePath);
        $this->assertPhpLintSuccessful($providerPath);
    }

    public function test_command_incrementally_adds_new_action_to_same_shared_route_and_controller(): void
    {
        [$filesystem, $basePath, $bootstrapPath] = $this->makeWorkspace('readmodel-incremental');
        $generator = $this->makeGenerator($filesystem, $basePath, $bootstrapPath);
        $this->app->bind(ModuleReadModelScaffoldGenerator::class, static fn () => $generator);

        $first = [
            'module' => 'Keuangan',
            '--table' => 'vw_statistik_mahasiswa',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/statistik-mahasiswa',
        ];
        $second = [
            'module' => 'Keuangan',
            '--table' => 'vw_statistik_dosen',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/statistik-dosen',
        ];

        $this->artisan('core:module:readmodel', $first)->assertExitCode(0);
        $this->artisan('core:module:readmodel', $second)->assertExitCode(0);

        $routePath = $basePath.'/app/Modules/Keuangan/Presentation/Routes/Dashboard/Charts.php';
        $controllerPath = $basePath.'/app/Modules/Keuangan/Presentation/Http/Controllers/Dashboard/ChartsController.php';
        $policyPath = $basePath.'/app/Modules/Keuangan/Domain/Policies/Dashboard/DashboardChartsPolicy.php';
        $providerPath = $basePath.'/app/Modules/Keuangan/Infrastructure/KeuanganServiceProvider.php';
        $secondModelPath = $basePath.'/app/Modules/Keuangan/Infrastructure/Eloquent/Dashboard/VwStatistikDosen.php';
        $secondQueryPath = $basePath.'/app/Modules/Keuangan/Application/Queries/Dashboard/GetVwStatistikDosenReadModelQuery.php';
        $secondSearchCatalogPath = $basePath.'/app/Modules/Keuangan/Domain/Support/Dashboard/VwStatistikDosenSearchCatalog.php';
        $secondSortCatalogPath = $basePath.'/app/Modules/Keuangan/Domain/Support/Dashboard/VwStatistikDosenSortCatalog.php';
        $secondRequestPath = $basePath.'/app/Modules/Keuangan/Presentation/Http/Requests/Dashboard/StatistikDosenRequest.php';
        $secondResourcePath = $basePath.'/app/Modules/Keuangan/Presentation/Http/Resources/Dashboard/VwStatistikDosenResource.php';

        $routeContents = $filesystem->get($routePath);
        $controllerContents = $filesystem->get($controllerPath);
        $policyContents = $filesystem->get($policyPath);
        $providerContents = $filesystem->get($providerPath);

        self::assertSame(2, substr_count($routeContents, '<readmodel-block'));
        self::assertStringContainsString("Route::get('statistik-mahasiswa', 'statistikMahasiswa')", $routeContents);
        self::assertStringContainsString("Route::get('statistik-dosen', 'statistikDosen')", $routeContents);
        self::assertStringContainsString('public function statistikMahasiswa(', $controllerContents);
        self::assertStringContainsString('public function statistikDosen(', $controllerContents);
        self::assertStringContainsString('public function statistikMahasiswa(Authenticatable $actor): bool', $policyContents);
        self::assertStringContainsString('public function statistikDosen(Authenticatable $actor): bool', $policyContents);
        self::assertSame(1, substr_count($providerContents, 'use App\\Modules\\Keuangan\\Domain\\Policies\\Dashboard\\DashboardChartsPolicy;'));
        self::assertSame(1, substr_count($providerContents, 'use App\\Modules\\Keuangan\\Infrastructure\\Eloquent\\Dashboard\\VwStatistikMahasiswa;'));
        self::assertSame(1, substr_count($providerContents, 'use App\\Modules\\Keuangan\\Infrastructure\\Eloquent\\Dashboard\\VwStatistikDosen;'));
        self::assertFileExists($secondModelPath);
        self::assertFileExists($secondQueryPath);
        self::assertFileExists($secondSearchCatalogPath);
        self::assertFileExists($secondSortCatalogPath);
        self::assertFileExists($secondRequestPath);
        self::assertFileExists($secondResourcePath);

        $this->assertPhpLintSuccessful($routePath);
        $this->assertPhpLintSuccessful($controllerPath);
        $this->assertPhpLintSuccessful($policyPath);
        $this->assertPhpLintSuccessful($providerPath);
    }

    public function test_command_incrementally_registers_policy_mapping_even_when_provider_policy_array_has_trailing_whitespace(): void
    {
        [$filesystem, $basePath, $bootstrapPath] = $this->makeWorkspace('readmodel-provider-policy-regression');
        $generator = $this->makeGenerator($filesystem, $basePath, $bootstrapPath);
        $this->app->bind(ModuleReadModelScaffoldGenerator::class, static fn () => $generator);

        $first = [
            'module' => 'Keuangan',
            '--table' => 'vw_sum_piutang_mhs_smtaktif',
            '--folder' => 'Report',
            '--file' => 'SummaryBiaya',
            '--route' => 'report/summary-biaya-perkuliahan-aktif',
        ];
        $second = [
            'module' => 'Keuangan',
            '--table' => 'vw_sum_biaya_mhs_by_semester',
            '--folder' => 'Report',
            '--file' => 'SummaryBiaya',
            '--route' => 'report/biaya-perkuliahan-semesteran',
        ];

        $this->artisan('core:module:readmodel', $first)->assertExitCode(0);

        $providerPath = $basePath.'/app/Modules/Keuangan/Infrastructure/KeuanganServiceProvider.php';
        $filesystem->put(
            $providerPath,
            str_replace("\$policies = [\n", "\$policies = [            \n", $filesystem->get($providerPath))
        );

        $this->artisan('core:module:readmodel', $second)->assertExitCode(0);

        $providerContents = $filesystem->get($providerPath);

        self::assertStringContainsString(
            'VwSumPiutangMhsSmtaktif::class => ReportSummaryBiayaPolicy::class,',
            $providerContents
        );
        self::assertStringContainsString(
            'VwSumBiayaMhsBySemester::class => ReportSummaryBiayaPolicy::class,',
            $providerContents
        );
        self::assertSame(1, substr_count($providerContents, 'use App\\Modules\\Keuangan\\Domain\\Policies\\Report\\ReportSummaryBiayaPolicy;'));
        self::assertSame(1, substr_count($providerContents, 'use App\\Modules\\Keuangan\\Infrastructure\\Eloquent\\Report\\VwSumPiutangMhsSmtaktif;'));
        self::assertSame(1, substr_count($providerContents, 'use App\\Modules\\Keuangan\\Infrastructure\\Eloquent\\Report\\VwSumBiayaMhsBySemester;'));

        $this->assertPhpLintSuccessful($providerPath);
    }

    public function test_command_generates_distinct_policy_names_for_same_shared_file_name_in_different_folders(): void
    {
        [$filesystem, $basePath, $bootstrapPath] = $this->makeWorkspace('readmodel-distinct-policy-names');
        $generator = $this->makeGenerator($filesystem, $basePath, $bootstrapPath);
        $this->app->bind(ModuleReadModelScaffoldGenerator::class, static fn () => $generator);

        $this->artisan('core:module:readmodel', [
            'module' => 'Akademik',
            '--table' => 'vw_statistik_mahasiswa',
            '--folder' => 'Jadwal',
            '--file' => 'Summary',
            '--route' => 'jadwal/summary-mahasiswa',
        ])->assertExitCode(0);

        $this->artisan('core:module:readmodel', [
            'module' => 'Akademik',
            '--table' => 'vw_statistik_dosen',
            '--folder' => 'Kurikulum',
            '--file' => 'Summary',
            '--route' => 'kurikulum/summary-dosen',
        ])->assertExitCode(0);

        $providerPath = $basePath.'/app/Modules/Akademik/Infrastructure/AkademikServiceProvider.php';
        $providerContents = $filesystem->get($providerPath);

        self::assertStringContainsString(
            'use App\\Modules\\Akademik\\Domain\\Policies\\Jadwal\\JadwalSummaryPolicy;',
            $providerContents
        );
        self::assertStringContainsString(
            'use App\\Modules\\Akademik\\Domain\\Policies\\Kurikulum\\KurikulumSummaryPolicy;',
            $providerContents
        );
        self::assertStringContainsString(
            'VwStatistikMahasiswa::class => JadwalSummaryPolicy::class,',
            $providerContents
        );
        self::assertStringContainsString(
            'VwStatistikDosen::class => KurikulumSummaryPolicy::class,',
            $providerContents
        );
        self::assertFileExists(
            $basePath.'/app/Modules/Akademik/Domain/Policies/Jadwal/JadwalSummaryPolicy.php'
        );
        self::assertFileExists(
            $basePath.'/app/Modules/Akademik/Domain/Policies/Kurikulum/KurikulumSummaryPolicy.php'
        );

        $this->assertPhpLintSuccessful($providerPath);
    }

    public function test_command_aliases_generated_policy_when_provider_local_import_name_is_already_used(): void
    {
        [$filesystem, $basePath, $bootstrapPath] = $this->makeWorkspace('readmodel-provider-import-alias-conflict');
        $generator = $this->makeGenerator($filesystem, $basePath, $bootstrapPath);
        $this->app->bind(ModuleReadModelScaffoldGenerator::class, static fn () => $generator);

        $this->artisan('core:module:readmodel', [
            'module' => 'Akademik',
            '--table' => 'vw_statistik_mahasiswa',
            '--folder' => 'Jadwal',
            '--file' => 'Summary',
            '--route' => 'jadwal/summary-mahasiswa',
        ])->assertExitCode(0);

        $providerPath = $basePath.'/app/Modules/Akademik/Infrastructure/AkademikServiceProvider.php';
        $providerContents = $filesystem->get($providerPath);
        $providerContents = preg_replace(
            '/(namespace .*?;\n\n)/s',
            "$1use App\\Modules\\Akademik\\Domain\\Policies\\Kurikulum\\SummaryPolicy as KurikulumSummaryPolicy;\n",
            $providerContents,
            1,
        ) ?? $providerContents;
        $filesystem->put($providerPath, $providerContents);

        $this->artisan('core:module:readmodel', [
            'module' => 'Akademik',
            '--table' => 'vw_statistik_dosen',
            '--folder' => 'Kurikulum',
            '--file' => 'Summary',
            '--route' => 'kurikulum/summary-dosen',
            '--force' => true,
        ])->assertExitCode(0);

        $providerContents = $filesystem->get($providerPath);

        self::assertStringContainsString(
            'use App\\Modules\\Akademik\\Domain\\Policies\\Kurikulum\\SummaryPolicy as KurikulumSummaryPolicy;',
            $providerContents,
        );
        self::assertStringContainsString(
            'use App\\Modules\\Akademik\\Domain\\Policies\\Kurikulum\\KurikulumSummaryPolicy as ReadModelKurikulumSummaryPolicy;',
            $providerContents,
        );
        self::assertStringContainsString(
            'VwStatistikDosen::class => ReadModelKurikulumSummaryPolicy::class,',
            $providerContents,
        );
        self::assertSame(1, substr_count($providerContents, ' as KurikulumSummaryPolicy;'));

        $this->assertPhpLintSuccessful($providerPath);
    }

    public function test_command_fails_when_table_conflicts_in_same_shared_file(): void
    {
        [$filesystem, $basePath, $bootstrapPath] = $this->makeWorkspace('readmodel-table-conflict');
        $generator = $this->makeGenerator($filesystem, $basePath, $bootstrapPath);
        $this->app->bind(ModuleReadModelScaffoldGenerator::class, static fn () => $generator);

        $this->artisan('core:module:readmodel', [
            'module' => 'Keuangan',
            '--table' => 'vw_statistik_mahasiswa',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/statistik-mahasiswa',
        ])->assertExitCode(0);

        $this->artisan('core:module:readmodel', [
            'module' => 'Keuangan',
            '--table' => 'vw_statistik_mahasiswa',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/rekap-mahasiswa',
        ])
            ->expectsOutputToContain('Konflik readmodel pada file shared')
            ->assertExitCode(1);

        self::assertFileDoesNotExist($basePath.'/app/Modules/Keuangan/Presentation/Http/Requests/Dashboard/RekapMahasiswaRequest.php');
    }

    public function test_command_fails_when_action_conflicts_in_same_shared_file(): void
    {
        [$filesystem, $basePath, $bootstrapPath] = $this->makeWorkspace('readmodel-action-conflict');
        $generator = $this->makeGenerator($filesystem, $basePath, $bootstrapPath);
        $this->app->bind(ModuleReadModelScaffoldGenerator::class, static fn () => $generator);

        $this->artisan('core:module:readmodel', [
            'module' => 'Keuangan',
            '--table' => 'vw_statistik_mahasiswa',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/statistik-mahasiswa',
        ])->assertExitCode(0);

        $this->artisan('core:module:readmodel', [
            'module' => 'Keuangan',
            '--table' => 'vw_statistik_dosen',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/statistik-mahasiswa',
        ])
            ->expectsOutputToContain('Konflik readmodel pada file shared')
            ->assertExitCode(1);
    }

    public function test_command_force_replaces_matching_block_without_removing_other_blocks(): void
    {
        [$filesystem, $basePath, $bootstrapPath] = $this->makeWorkspace('readmodel-force');
        $generator = $this->makeGenerator($filesystem, $basePath, $bootstrapPath);
        $this->app->bind(ModuleReadModelScaffoldGenerator::class, static fn () => $generator);

        $first = [
            'module' => 'Keuangan',
            '--table' => 'vw_statistik_mahasiswa',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/statistik-mahasiswa',
        ];
        $second = [
            'module' => 'Keuangan',
            '--table' => 'vw_statistik_dosen',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/statistik-dosen',
        ];

        $this->artisan('core:module:readmodel', $first)->assertExitCode(0);
        $this->artisan('core:module:readmodel', $second)->assertExitCode(0);

        $routePath = $basePath.'/app/Modules/Keuangan/Presentation/Routes/Dashboard/Charts.php';
        $contents = str_replace("Route::get('statistik-mahasiswa', 'statistikMahasiswa')", "Route::get('statistik-mahasiswa-old', 'statistikMahasiswa')", $filesystem->get($routePath));
        $filesystem->put($routePath, $contents);

        $this->artisan('core:module:readmodel', $first + ['--force' => true])
            ->expectsOutputToContain('Readmodel scaffold generation completed.')
            ->assertExitCode(0);

        $routeContents = $filesystem->get($routePath);
        self::assertStringContainsString("Route::get('statistik-mahasiswa', 'statistikMahasiswa')", $routeContents);
        self::assertStringContainsString("Route::get('statistik-dosen', 'statistikDosen')", $routeContents);
        self::assertSame(2, substr_count($routeContents, '<readmodel-block'));
    }

    public function test_command_replace_updates_only_matching_existing_readmodel_in_target_shared_file(): void
    {
        [$filesystem, $basePath, $bootstrapPath] = $this->makeWorkspace('readmodel-replace');
        $generator = $this->makeGenerator($filesystem, $basePath, $bootstrapPath);
        $this->app->bind(ModuleReadModelScaffoldGenerator::class, static fn () => $generator);

        $first = [
            'module' => 'Keuangan',
            '--table' => 'vw_statistik_mahasiswa',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/statistik-mahasiswa',
        ];
        $second = [
            'module' => 'Keuangan',
            '--table' => 'vw_statistik_dosen',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/statistik-dosen',
        ];

        $this->artisan('core:module:readmodel', $first)->assertExitCode(0);
        $this->artisan('core:module:readmodel', $second)->assertExitCode(0);

        $this->artisan('core:module:readmodel', [
            'module' => 'Keuangan',
            '--table' => 'laporan_statistik_view',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/statistik-mahasiswa',
            '--replace' => true,
        ])
            ->expectsOutputToContain('Readmodel scaffold generation completed.')
            ->assertExitCode(0);

        $routePath = $basePath.'/app/Modules/Keuangan/Presentation/Routes/Dashboard/Charts.php';
        $controllerPath = $basePath.'/app/Modules/Keuangan/Presentation/Http/Controllers/Dashboard/ChartsController.php';
        $policyPath = $basePath.'/app/Modules/Keuangan/Domain/Policies/Dashboard/DashboardChartsPolicy.php';
        $routeContents = $filesystem->get($routePath);
        $controllerContents = $filesystem->get($controllerPath);
        $policyContents = $filesystem->get($policyPath);

        self::assertSame(2, substr_count($routeContents, '<readmodel-block'));
        self::assertStringContainsString('<readmodel-block table=laporan_statistik_view action=statistikMahasiswa>', $routeContents);
        self::assertStringContainsString('<readmodel-block table=vw_statistik_dosen action=statistikDosen>', $routeContents);
        self::assertStringContainsString("// </readmodel-block>\n    });", $routeContents);
        self::assertStringContainsString('use App\\Modules\\Keuangan\\Presentation\\Http\\Requests\\Dashboard\\StatistikMahasiswaRequest;', $controllerContents);
        self::assertStringContainsString('use App\\Modules\\Keuangan\\Application\\Queries\\Dashboard\\GetLaporanStatistikViewReadModelQuery;', $controllerContents);
        self::assertStringContainsString("public function statistikMahasiswa(", $controllerContents);
        self::assertStringContainsString("        StatistikMahasiswaRequest \$request,", $controllerContents);
        self::assertStringContainsString("        GetLaporanStatistikViewReadModelQuery \$query", $controllerContents);
        self::assertStringContainsString("Gate::authorize('statistikMahasiswa', LaporanStatistikView::class);", $controllerContents);
        self::assertStringContainsString('public function statistikMahasiswa(Authenticatable $actor): bool', $policyContents);
        self::assertStringContainsString('public function statistikDosen(Authenticatable $actor): bool', $policyContents);

        self::assertFileExists($basePath.'/app/Modules/Keuangan/Presentation/Http/Requests/Dashboard/StatistikMahasiswaRequest.php');
        self::assertFileExists($basePath.'/app/Modules/Keuangan/Application/Queries/Dashboard/GetLaporanStatistikViewReadModelQuery.php');
        self::assertFileExists($basePath.'/app/Modules/Keuangan/Infrastructure/Eloquent/Dashboard/LaporanStatistikView.php');
    }

    public function test_command_replace_fails_when_target_readmodel_does_not_exist_in_shared_file(): void
    {
        [$filesystem, $basePath, $bootstrapPath] = $this->makeWorkspace('readmodel-replace-missing');
        $generator = $this->makeGenerator($filesystem, $basePath, $bootstrapPath);
        $this->app->bind(ModuleReadModelScaffoldGenerator::class, static fn () => $generator);

        $this->artisan('core:module:readmodel', [
            'module' => 'Keuangan',
            '--table' => 'vw_statistik_dosen',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/statistik-dosen',
        ])->assertExitCode(0);

        $this->artisan('core:module:readmodel', [
            'module' => 'Keuangan',
            '--table' => 'laporan_statistik_view',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/statistik-mahasiswa',
            '--replace' => true,
        ])
            ->expectsOutputToContain('Mode --replace tidak menemukan readmodel existing')
            ->assertExitCode(1);

        self::assertFileDoesNotExist($basePath.'/app/Modules/Keuangan/Presentation/Http/Requests/Dashboard/StatistikMahasiswaRequest.php');
    }

    public function test_command_dry_run_only_marks_planned_files(): void
    {
        [$filesystem, $basePath, $bootstrapPath] = $this->makeWorkspace('readmodel-dry-run');
        $generator = $this->makeGenerator($filesystem, $basePath, $bootstrapPath);
        $this->app->bind(ModuleReadModelScaffoldGenerator::class, static fn () => $generator);

        $this->artisan('core:module:readmodel', [
            'module' => 'Keuangan',
            '--table' => 'vw_statistik_mahasiswa',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/statistik-mahasiswa',
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('[planned]')
            ->assertExitCode(0);

        self::assertFileDoesNotExist($basePath.'/app/Modules/Keuangan/Presentation/Routes/Dashboard/Charts.php');
    }

    public function test_command_validates_required_folder_and_file_options(): void
    {
        [$filesystem, $basePath, $bootstrapPath] = $this->makeWorkspace('readmodel-validation');
        $generator = $this->makeGenerator($filesystem, $basePath, $bootstrapPath);
        $this->app->bind(ModuleReadModelScaffoldGenerator::class, static fn () => $generator);

        $this->artisan('core:module:readmodel', [
            'module' => 'Keuangan',
            '--table' => 'vw_statistik_mahasiswa',
            '--route' => 'dashboard/statistik-mahasiswa',
        ])
            ->expectsOutputToContain('Option --folder wajib')
            ->assertExitCode(1);
    }

    public function test_command_fails_when_source_table_is_missing(): void
    {
        [$filesystem, $basePath, $bootstrapPath] = $this->makeWorkspace('readmodel-missing-table');
        $generator = $this->makeGenerator($filesystem, $basePath, $bootstrapPath);
        $this->app->bind(ModuleReadModelScaffoldGenerator::class, static fn () => $generator);

        $this->artisan('core:module:readmodel', [
            'module' => 'Keuangan',
            '--table' => 'vw_tidak_ada',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/statistik-mahasiswa',
        ])
            ->expectsOutputToContain('Sumber DB readmodel [vw_tidak_ada] tidak ditemukan sebagai table, view, or materialized view di schema fisik database aktif.')
            ->assertExitCode(1);

        self::assertFileDoesNotExist($basePath.'/app/Modules/Keuangan/Infrastructure/KeuanganServiceProvider.php');
    }

    public function test_command_fails_when_source_table_is_missing_on_named_connection_with_clear_message(): void
    {
        [$filesystem, $basePath, $bootstrapPath] = $this->makeWorkspace('readmodel-missing-table-connection');
        $generator = $this->makeGenerator($filesystem, $basePath, $bootstrapPath);
        $this->app->bind(ModuleReadModelScaffoldGenerator::class, static fn () => $generator);

        $this->artisan('core:module:readmodel', [
            'module' => 'Keuangan',
            '--table' => 'vw_tidak_ada',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/statistik-mahasiswa',
            '--connection' => 'pgsql_reporting',
        ])
            ->expectsOutputToContain('Sumber DB readmodel [vw_tidak_ada] tidak ditemukan sebagai table, view, or materialized view di schema fisik database aktif pada koneksi [pgsql_reporting].')
            ->assertExitCode(1);

        self::assertFileDoesNotExist($basePath.'/app/Modules/Keuangan/Infrastructure/KeuanganServiceProvider.php');
    }

    public function test_command_falls_back_to_view_when_table_is_not_found(): void
    {
        [$filesystem, $basePath, $bootstrapPath] = $this->makeWorkspace('readmodel-view-fallback');
        $generator = $this->makeGenerator($filesystem, $basePath, $bootstrapPath);
        $this->app->bind(ModuleReadModelScaffoldGenerator::class, static fn () => $generator);

        $this->artisan('core:module:readmodel', [
            'module' => 'Keuangan',
            '--table' => 'laporan_statistik_view',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/statistik-view',
        ])
            ->expectsOutputToContain('Readmodel scaffold generation completed.')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Keuangan/Infrastructure/Eloquent/Dashboard/LaporanStatistikView.php');
        self::assertFileExists($basePath.'/app/Modules/Keuangan/Presentation/Http/Requests/Dashboard/StatistikViewRequest.php');
    }

    public function test_command_falls_back_to_materialized_view_when_table_and_view_are_not_found(): void
    {
        [$filesystem, $basePath, $bootstrapPath] = $this->makeWorkspace('readmodel-matview-fallback');
        $generator = $this->makeGenerator($filesystem, $basePath, $bootstrapPath);
        $this->app->bind(ModuleReadModelScaffoldGenerator::class, static fn () => $generator);

        $this->artisan('core:module:readmodel', [
            'module' => 'Keuangan',
            '--table' => 'mv_ringkasan_tagihan',
            '--folder' => 'Dashboard',
            '--file' => 'Charts',
            '--route' => 'dashboard/ringkasan-tagihan',
        ])
            ->expectsOutputToContain('Readmodel scaffold generation completed.')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Keuangan/Infrastructure/Eloquent/Dashboard/MvRingkasanTagihan.php');
        self::assertFileExists($basePath.'/app/Modules/Keuangan/Presentation/Http/Requests/Dashboard/RingkasanTagihanRequest.php');
    }

    public function test_command_rehomes_existing_misplaced_requires_when_adding_new_readmodel_route(): void
    {
        [$filesystem, $basePath, $bootstrapPath] = $this->makeWorkspace('readmodel-route-normalize');
        $generator = $this->makeGenerator($filesystem, $basePath, $bootstrapPath);
        $this->app->bind(ModuleReadModelScaffoldGenerator::class, static fn () => $generator);

        $apiPath = $basePath.'/app/Modules/Keuangan/Presentation/Routes/api.php';
        $filesystem->ensureDirectoryExists(dirname($apiPath));
        $filesystem->put($apiPath, <<<'PHP'
<?php

use Illuminate\Support\Facades\Route;

Route::prefix('api/keuangan')
    ->name('keuangan.')
    ->middleware(['api', 'force.json', 'request.id', 'security.headers'])
    ->group(function (): void {
        Route::middleware(['auth:api'])->group(function (): void {
        });
            require __DIR__.'/Seting/AkunMahasiswa.php';
    });
PHP);

        $this->artisan('core:module:readmodel', [
            'module' => 'Keuangan',
            '--table' => 'vw_statistik_mahasiswa',
            '--folder' => 'Report',
            '--file' => 'Summary',
            '--route' => 'report/summary',
        ])
            ->expectsOutputToContain('Readmodel scaffold generation completed.')
            ->assertExitCode(0);

        $apiContents = $filesystem->get($apiPath);

        self::assertStringContainsString(<<<'PHP'
Route::middleware(['auth:api'])->group(function (): void {
            require __DIR__.'/Seting/AkunMahasiswa.php';
            require __DIR__.'/Report/Summary.php';
        });
PHP, $apiContents);
        self::assertSame(1, substr_count($apiContents, "require __DIR__.'/Seting/AkunMahasiswa.php';"));
        self::assertSame(1, substr_count($apiContents, "require __DIR__.'/Report/Summary.php';"));
        self::assertStringNotContainsString(<<<'PHP'
        });
            require __DIR__.'/Seting/AkunMahasiswa.php';
PHP, $apiContents);
    }

    private function makeWorkspace(string $prefix): array
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/'.$prefix.'-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        return [$filesystem, $basePath, $bootstrapPath];
    }

    private function makeGenerator(Filesystem $filesystem, string $basePath, string $bootstrapPath): ModuleReadModelScaffoldGenerator
    {
        return new ModuleReadModelScaffoldGenerator(
            inspector: new ConsoleReadModelSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );
    }

    private function assertPhpLintSuccessful(string $path): void
    {
        $command = escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($path).' 2>&1';
        exec($command, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new RuntimeException("PHP lint failed for {$path}:\n".implode("\n", $output));
        }

        self::assertStringContainsString('No syntax errors detected', implode("\n", $output));
    }
}

final class ConsoleReadModelSchemaInspector implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        $table = $this->normalizeTable($table);

        return match ($table) {
            'vw_sum_piutang_mhs_smtaktif' => [
                'table' => 'vw_sum_piutang_mhs_smtaktif',
                'columns' => [
                    ['name' => 'id_mahasiswa_account', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false],
                    ['name' => 'id_tahun_akademik_aktif', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false],
                    ['name' => 'total_tagihan', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false],
                ],
                'indexes' => [],
                'foreign_keys' => [],
            ],
            'vw_sum_biaya_mhs_by_semester' => [
                'table' => 'vw_sum_biaya_mhs_by_semester',
                'columns' => [
                    ['name' => 'id_mahasiswa_account', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false],
                    ['name' => 'id_tahun_akademik', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false],
                    ['name' => 'total_tagihan', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false],
                ],
                'indexes' => [],
                'foreign_keys' => [],
            ],
            'vw_statistik_mahasiswa' => [
                'table' => 'vw_statistik_mahasiswa',
                'columns' => [
                    ['name' => 'program_studi', 'type_name' => 'varchar', 'type' => 'character varying(150)', 'nullable' => false],
                    ['name' => 'total_mahasiswa', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false],
                    ['name' => 'angkatan', 'type_name' => 'varchar', 'type' => 'character varying(4)', 'nullable' => true],
                ],
                'indexes' => [],
                'foreign_keys' => [],
            ],
            'vw_statistik_dosen' => [
                'table' => 'vw_statistik_dosen',
                'columns' => [
                    ['name' => 'fakultas', 'type_name' => 'varchar', 'type' => 'character varying(150)', 'nullable' => false],
                    ['name' => 'total_dosen', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false],
                    ['name' => 'status_aktif', 'type_name' => 'bool', 'type' => 'boolean', 'nullable' => false],
                ],
                'indexes' => [],
                'foreign_keys' => [],
            ],
            'laporan_statistik_view' => [
                'table' => 'laporan_statistik_view',
                'columns' => [
                    ['name' => 'label', 'type_name' => 'varchar', 'type' => 'character varying(120)', 'nullable' => false],
                    ['name' => 'jumlah', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false],
                ],
                'indexes' => [],
                'foreign_keys' => [],
            ],
            'mv_ringkasan_tagihan' => [
                'table' => 'mv_ringkasan_tagihan',
                'columns' => [
                    ['name' => 'periode', 'type_name' => 'varchar', 'type' => 'character varying(20)', 'nullable' => false],
                    ['name' => 'total_tagihan', 'type_name' => 'numeric', 'type' => 'numeric(14,2)', 'nullable' => false],
                ],
                'indexes' => [],
                'foreign_keys' => [],
            ],
            default => throw new RuntimeException('Unknown test table: '.$table),
        };
    }

    public function getTableListing(?string $connection = null): array
    {
        return [
            'vw_sum_piutang_mhs_smtaktif',
            'vw_sum_biaya_mhs_by_semester',
            'vw_statistik_mahasiswa',
            'vw_statistik_dosen',
            'laporan_statistik_view',
            'mv_ringkasan_tagihan',
        ];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return in_array($this->normalizeTable($table), [
            'vw_statistik_mahasiswa',
            'vw_statistik_dosen',
        ], true);
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        $schema = $this->inspectTable($table, $connection);

        foreach ($schema['columns'] as $definition) {
            if (($definition['name'] ?? null) === $column) {
                return true;
            }
        }

        return false;
    }

    public function hasView(string $table, ?string $connection = null): bool
    {
        return in_array($this->normalizeTable($table), [
            'vw_sum_piutang_mhs_smtaktif',
            'vw_sum_biaya_mhs_by_semester',
            'laporan_statistik_view',
        ], true);
    }

    public function hasMaterializedView(string $table, ?string $connection = null): bool
    {
        return in_array($this->normalizeTable($table), [
            'mv_ringkasan_tagihan',
        ], true);
    }

    public function inspectMaterializedView(string $table, ?string $connection = null): array
    {
        return $this->inspectTable($table, $connection);
    }

    private function normalizeTable(string $table): string
    {
        $table = trim($table);

        if (! str_contains($table, '.')) {
            return $table;
        }

        $segments = explode('.', $table);

        return (string) end($segments);
    }
}
