<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV2Generator;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;
use Tests\Unit\FakeSchemaInspectorV2;

final class GenerateModuleCrudScaffoldV2CommandTest extends TestCase
{
    public function test_command_generates_subresource_route_file(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v2-command-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV2Generator(
            inspector: new FakeSchemaInspectorV2(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV2Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffold-v2', [
            'module' => 'Academic',
            'tables' => ['public.academic_students'],
            '--subresource' => '1',
            '--force' => true,
        ])
            ->expectsOutputToContain('Scaffold v2 generation completed.')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Academic/Presentation/Routes/department-student.php');
        self::assertStringContainsString(
            'protected $fillable = [',
            $filesystem->get($basePath.'/app/Modules/Academic/Infrastructure/Eloquent/Student.php')
        );
    }
}
