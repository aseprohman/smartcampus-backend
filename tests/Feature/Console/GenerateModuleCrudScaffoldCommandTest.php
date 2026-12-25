<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldGenerator;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;
use Tests\Unit\FakeSchemaInspector;

final class GenerateModuleCrudScaffoldCommandTest extends TestCase
{
    public function test_command_parses_options_and_reports_summary(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-command-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldGenerator(
            inspector: new FakeSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldGenerator::class, static fn () => $generator);

        $this->artisan('core:module:scaffold', [
            'module' => 'Academic',
            'tables' => ['public.academic_departments'],
            '--validation' => 'off',
            '--force' => true,
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('Scaffold generation completed.')
            ->expectsOutputToContain('written: 0')
            ->expectsOutputToContain('planned:')
            ->assertExitCode(0);
    }

    public function test_command_supports_bulk_option_disabled(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-command-no-bulk-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldGenerator(
            inspector: new FakeSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldGenerator::class, static fn () => $generator);

        $this->artisan('core:module:scaffold', [
            'module' => 'Academic',
            'tables' => ['public.academic_departments'],
            '--bulk' => '0',
            '--force' => true,
        ])->assertExitCode(0);

        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/DTO/BulkUpsertDepartmentItemData.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Actions/BulkUpsertDepartmentAction.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Presentation/Http/Requests/BulkUpsertDepartmentRequest.php');
    }
}
