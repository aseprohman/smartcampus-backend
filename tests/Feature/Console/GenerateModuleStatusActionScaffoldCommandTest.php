<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV4Generator;
use App\Core\Application\Support\Scaffolding\ModuleStatusActionScaffoldGenerator;
use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

final class GenerateModuleStatusActionScaffoldCommandTest extends TestCase
{
    public function test_command_incrementally_adds_status_endpoint_without_rewriting_crud_artifacts(): void
    {
        [$filesystem, $basePath] = $this->makeScaffoldWorkspace('status-action-happy');
        $modelPath = $basePath.'/app/Modules/PMB/Infrastructure/Eloquent/Seting/MJalurPendaftaran.php';
        $migrationPath = $this->firstFile($basePath.'/app/Modules/PMB/Infrastructure/Migrations/Seting');
        $modelHash = md5_file($modelPath);
        $migrationHash = md5_file($migrationPath);

        $this->artisan('core:module:scaffold-action', [
            'module' => 'PMB',
            '--table' => 'm_jalur_pendaftaran',
            '--route' => 'seting/jalur',
            '--folder' => 'Seting',
            '--status' => 'approve,reject',
        ])
            ->expectsOutputToContain('Status action scaffold generation completed.')
            ->assertExitCode(0);

        $actionPath = $basePath.'/app/Modules/PMB/Application/Actions/Seting/UpdateMJalurPendaftaranStatusAction.php';
        $controllerPath = $basePath.'/app/Modules/PMB/Presentation/Http/Controllers/Seting/JalurController.php';
        $routePath = $basePath.'/app/Modules/PMB/Presentation/Routes/Seting/Jalur.php';
        $policyPath = $basePath.'/app/Modules/PMB/Domain/Policies/Seting/MJalurPendaftaranPolicy.php';

        self::assertFileExists($actionPath);
        self::assertSame($modelHash, md5_file($modelPath));
        self::assertSame($migrationHash, md5_file($migrationPath));
        self::assertStringContainsString("'approve',", $filesystem->get($actionPath));
        self::assertStringContainsString("'reject',", $filesystem->get($actionPath));
        self::assertStringContainsString('public function approve(', $filesystem->get($controllerPath));
        self::assertStringContainsString("Gate::authorize('updateApproveStatus', \$model);", $filesystem->get($controllerPath));
        self::assertStringContainsString("Route::post('{mJalurPendaftaranId}/approve', 'approve')", $filesystem->get($routePath));
        self::assertStringContainsString('permission:pmb.seting.jalur.approve', $filesystem->get($routePath));
        self::assertStringContainsString('public function updateRejectStatus(', $filesystem->get($policyPath));

        $this->assertPhpLintSuccessful($actionPath);
        $this->assertPhpLintSuccessful($controllerPath);
        $this->assertPhpLintSuccessful($routePath);
        $this->assertPhpLintSuccessful($policyPath);
    }

    public function test_command_is_additive_idempotent_and_force_only_replaces_owned_blocks(): void
    {
        [$filesystem, $basePath] = $this->makeScaffoldWorkspace('status-action-additive');
        $params = [
            'module' => 'PMB',
            '--table' => 'm_jalur_pendaftaran',
            '--route' => 'seting/jalur',
            '--folder' => 'Seting',
            '--status' => 'approve',
        ];

        $this->artisan('core:module:scaffold-action', $params)->assertExitCode(0);
        $this->artisan('core:module:scaffold-action', $params)
            ->expectsOutputToContain(' - skipped: 4')
            ->assertExitCode(0);

        $this->artisan('core:module:scaffold-action', [
            ...$params,
            '--status' => 'cancelled',
        ])->assertExitCode(0);

        $actionPath = $basePath.'/app/Modules/PMB/Application/Actions/Seting/UpdateMJalurPendaftaranStatusAction.php';
        $controllerPath = $basePath.'/app/Modules/PMB/Presentation/Http/Controllers/Seting/JalurController.php';
        $actionContents = $filesystem->get($actionPath);
        $controllerContents = $filesystem->get($controllerPath);

        self::assertSame(1, substr_count($actionContents, "'approve',"));
        self::assertSame(1, substr_count($actionContents, "'cancelled',"));
        self::assertSame(1, substr_count($controllerContents, 'public function approve('));
        self::assertSame(1, substr_count($controllerContents, 'public function cancelled('));

        $filesystem->put(
            $controllerPath,
            preg_replace(
                '/public function approve\(.*?\/\/ <\/scaffold-action:controller status=approve>/s',
                "public function broken(): void {}\n    // </scaffold-action:controller status=approve>",
                $controllerContents,
                1,
            ) ?? $controllerContents,
        );

        $this->artisan('core:module:scaffold-action', [...$params, '--force' => true])->assertExitCode(0);
        self::assertStringContainsString('public function approve(', $filesystem->get($controllerPath));
        self::assertStringNotContainsString('public function broken()', $filesystem->get($controllerPath));
    }

    public function test_dry_run_and_validation_failures_do_not_mutate_scaffold(): void
    {
        [$filesystem, $basePath] = $this->makeScaffoldWorkspace('status-action-dry-run');
        $controllerPath = $basePath.'/app/Modules/PMB/Presentation/Http/Controllers/Seting/JalurController.php';
        $before = $filesystem->get($controllerPath);

        $this->artisan('core:module:scaffold-action', [
            'module' => 'PMB',
            '--table' => 'm_jalur_pendaftaran',
            '--route' => 'seting/jalur',
            '--folder' => 'Seting',
            '--status' => 'approve,reject',
            '--dry-run' => true,
        ])
            ->expectsOutputToContain(' - planned: 4')
            ->assertExitCode(0);

        self::assertSame($before, $filesystem->get($controllerPath));
        self::assertFileDoesNotExist($basePath.'/app/Modules/PMB/Application/Actions/Seting/UpdateMJalurPendaftaranStatusAction.php');

        $this->artisan('core:module:scaffold-action', [
            'module' => 'PMB',
            '--table' => 'm_jalur_pendaftaran',
            '--status' => 'Approve Invalid',
        ])
            ->expectsOutputToContain('Option --status wajib berisi slug status')
            ->assertExitCode(1);

        $this->artisan('core:module:scaffold-action', [
            'module' => 'PMB',
            '--table' => 'missing_table',
            '--status' => 'approve',
        ])
            ->expectsOutputToContain('Tabel [missing_table] tidak ditemukan')
            ->assertExitCode(1);
    }

    public function test_command_fails_when_status_column_is_missing(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/status-action-missing-artifact-'.bin2hex(random_bytes(6));
        $filesystem->ensureDirectoryExists($basePath.'/app/Modules/PMB');
        $inspectorWithoutStatus = new StatusActionFakeSchemaInspector(false);

        $this->app->bind(
            ModuleStatusActionScaffoldGenerator::class,
            static fn () => new ModuleStatusActionScaffoldGenerator(
                inspector: $inspectorWithoutStatus,
                files: $filesystem,
                basePath: $basePath,
            ),
        );

        $params = [
            'module' => 'PMB',
            '--table' => 'm_jalur_pendaftaran',
            '--route' => 'seting/jalur',
            '--folder' => 'Seting',
            '--status' => 'approve',
        ];

        $this->artisan('core:module:scaffold-action', $params)
            ->expectsOutputToContain('tidak memiliki kolom [status]')
            ->assertExitCode(1);
    }

    public function test_command_fails_when_required_scaffold_artifact_is_missing(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/status-action-missing-artifact-'.bin2hex(random_bytes(6));
        $filesystem->ensureDirectoryExists($basePath.'/app/Modules/PMB');

        $inspectorWithStatus = new StatusActionFakeSchemaInspector();
        $this->app->bind(
            ModuleStatusActionScaffoldGenerator::class,
            static fn () => new ModuleStatusActionScaffoldGenerator(
                inspector: $inspectorWithStatus,
                files: $filesystem,
                basePath: $basePath,
            ),
        );

        $this->artisan('core:module:scaffold-action', [
            'module' => 'PMB',
            '--table' => 'm_jalur_pendaftaran',
            '--route' => 'seting/jalur',
            '--folder' => 'Seting',
            '--status' => 'approve',
        ])
            ->expectsOutputToContain('Artefak scaffold [model] tidak ditemukan')
            ->assertExitCode(1);
    }

    public function test_scaffold_v4_status_option_uses_the_shared_status_definition_and_renderer(): void
    {
        [$filesystem, $basePath] = $this->makeScaffoldWorkspace('status-action-v4-regression');

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'PMB',
            '--table' => ['m_jalur_pendaftaran'],
            '--route' => 'seting/jalur',
            '--folder' => 'Seting',
            '--bulk' => '0',
            '--action' => 'index,show,store,update,destroy',
            '--status' => 'draft,approved',
            '--force' => true,
        ])->assertExitCode(0);

        $actionPath = $basePath.'/app/Modules/PMB/Application/Actions/Seting/UpdateMJalurPendaftaranStatusAction.php';
        $controllerPath = $basePath.'/app/Modules/PMB/Presentation/Http/Controllers/Seting/JalurController.php';
        $actionContents = $filesystem->get($actionPath);
        $controllerContents = $filesystem->get($controllerPath);

        self::assertStringContainsString("'draft',", $actionContents);
        self::assertStringContainsString("'approved',", $actionContents);
        self::assertStringContainsString('public function approved(', $controllerContents);
        self::assertStringContainsString("Gate::authorize('updateApprovedStatus', \$model);", $controllerContents);
        $this->assertPhpLintSuccessful($actionPath);
    }

    public function test_manual_method_collision_fails_before_any_file_is_written(): void
    {
        [$filesystem, $basePath] = $this->makeScaffoldWorkspace('status-action-collision');
        $controllerPath = $basePath.'/app/Modules/PMB/Presentation/Http/Controllers/Seting/JalurController.php';
        $actionPath = $basePath.'/app/Modules/PMB/Application/Actions/Seting/UpdateMJalurPendaftaranStatusAction.php';
        $controller = $filesystem->get($controllerPath);
        $position = strrpos($controller, '}');
        self::assertNotFalse($position);
        $filesystem->put(
            $controllerPath,
            substr($controller, 0, $position)."    public function approve(): void {}\n}".substr($controller, $position + 1),
        );

        $this->artisan('core:module:scaffold-action', [
            'module' => 'PMB',
            '--table' => 'm_jalur_pendaftaran',
            '--route' => 'seting/jalur',
            '--folder' => 'Seting',
            '--status' => 'approve',
        ])
            ->expectsOutputToContain('berkonflik dengan code manual')
            ->assertExitCode(1);

        self::assertFileDoesNotExist($actionPath);
    }

    /** @return array{Filesystem, string} */
    private function makeScaffoldWorkspace(string $name): array
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/'.$name.'-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';
        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $inspector = new StatusActionFakeSchemaInspector();

        $crudGenerator = new ModuleCrudScaffoldV4Generator(
            inspector: $inspector,
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );
        $actionGenerator = new ModuleStatusActionScaffoldGenerator(
            inspector: $inspector,
            files: $filesystem,
            basePath: $basePath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $crudGenerator);
        $this->app->bind(ModuleStatusActionScaffoldGenerator::class, static fn () => $actionGenerator);

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'PMB',
            '--table' => ['m_jalur_pendaftaran'],
            '--route' => 'seting/jalur',
            '--folder' => 'Seting',
            '--bulk' => '0',
            '--action' => 'index,show,store,update,destroy',
            '--force' => true,
        ])->assertExitCode(0);

        return [$filesystem, $basePath];
    }

    private function firstFile(string $directory): string
    {
        $files = (new Filesystem())->files($directory);
        self::assertNotEmpty($files);

        return $files[0]->getPathname();
    }

    private function assertPhpLintSuccessful(string $path): void
    {
        $command = escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($path);
        exec($command, $output, $exitCode);

        self::assertSame(0, $exitCode, implode("\n", $output));
    }
}

final class StatusActionFakeSchemaInspector implements SchemaInspectorInterface
{
    public function __construct(
        private readonly bool $hasStatus = true,
    ) {}

    public function inspectTable(string $table, ?string $connection = null): array
    {
        $columns = [
            ['name' => 'id', 'type_name' => 'int8', 'type' => 'bigint', 'nullable' => false, 'default' => null, 'auto_increment' => true],
            ['name' => 'nama', 'type_name' => 'varchar', 'type' => 'string', 'nullable' => false, 'default' => null, 'auto_increment' => false],
            ['name' => 'created_at', 'type_name' => 'timestamp', 'type' => 'datetime', 'nullable' => true, 'default' => null, 'auto_increment' => false],
            ['name' => 'updated_at', 'type_name' => 'timestamp', 'type' => 'datetime', 'nullable' => true, 'default' => null, 'auto_increment' => false],
        ];

        if ($this->hasStatus) {
            $columns[] = ['name' => 'status', 'type_name' => 'varchar', 'type' => 'string', 'nullable' => false, 'default' => null, 'auto_increment' => false];
        }

        return [
            'table' => 'm_jalur_pendaftaran',
            'columns' => $columns,
            'indexes' => [
                ['name' => 'm_jalur_pendaftaran_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
            ],
            'foreign_keys' => [],
        ];
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['m_jalur_pendaftaran'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return in_array($table, ['m_jalur_pendaftaran', 'public.m_jalur_pendaftaran'], true);
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        $columns = ['id', 'nama', 'created_at', 'updated_at'];
        if ($this->hasStatus) {
            $columns[] = 'status';
        }

        return $this->hasTable($table, $connection) && in_array($column, $columns, true);
    }
}
