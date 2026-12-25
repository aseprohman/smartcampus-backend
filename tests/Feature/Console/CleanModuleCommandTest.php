<?php

namespace Tests\Feature\Console;

use App\Core\Application\Commands\CleanModuleCommand;
use App\Core\Application\Support\Scaffolding\ModuleDirectoryBackupArchiverInterface;
use App\Core\Application\Support\Scaffolding\ModuleDirectoryCleaner;
use App\Core\Application\Support\Scaffolding\ZipModuleDirectoryBackupArchiver;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

final class CleanModuleCommandTest extends TestCase
{
    public function test_command_supports_dry_run_for_single_module_cleanup(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-clean-command-dry-run-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';
        $modulePath = $basePath.'/app/Modules/System';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->ensureDirectoryExists($modulePath.'/Infrastructure');
        $filesystem->put($bootstrapPath, <<<'PHP'
<?php

return [
    App\Modules\System\Infrastructure\SystemServiceProvider::class,
];
PHP);
        $filesystem->put($modulePath.'/Infrastructure/SystemServiceProvider.php', "<?php\n");

        $this->app->bind(ModuleDirectoryBackupArchiverInterface::class, static fn () => new ZipModuleDirectoryBackupArchiver($filesystem));
        $this->app->bind(ModuleDirectoryCleaner::class, static fn () => new ModuleDirectoryCleaner(
            files: $filesystem,
            archiver: new ZipModuleDirectoryBackupArchiver($filesystem),
            basePath: $basePath,
        ));
        $this->app->bind(CleanModuleCommand::class, fn () => new CleanModuleCommand($this->app->make(ModuleDirectoryCleaner::class)));

        $this->artisan('core:module:clean', [
            'module' => 'System',
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('Module clean completed.')
            ->expectsOutputToContain('[module] System')
            ->assertExitCode(0);

        self::assertDirectoryExists($modulePath);
        self::assertFileExists($bootstrapPath);
        self::assertStringContainsString('SystemServiceProvider', $filesystem->get($bootstrapPath));
    }

    public function test_command_cleans_single_module_and_bootstrap_provider(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-clean-command-run-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';
        $modulePath = $basePath.'/app/Modules/System';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->ensureDirectoryExists($modulePath.'/Infrastructure');
        $filesystem->put($bootstrapPath, <<<'PHP'
<?php

return [
    App\Modules\IAM\Infrastructure\IAMServiceProvider::class,
    App\Modules\System\Infrastructure\SystemServiceProvider::class,
];
PHP);
        $filesystem->put($modulePath.'/Infrastructure/SystemServiceProvider.php', "<?php\n");

        $this->app->bind(ModuleDirectoryBackupArchiverInterface::class, static fn () => new ZipModuleDirectoryBackupArchiver($filesystem));
        $this->app->bind(ModuleDirectoryCleaner::class, static fn () => new ModuleDirectoryCleaner(
            files: $filesystem,
            archiver: new ZipModuleDirectoryBackupArchiver($filesystem),
            basePath: $basePath,
        ));
        $this->app->bind(CleanModuleCommand::class, fn () => new CleanModuleCommand($this->app->make(ModuleDirectoryCleaner::class)));

        $this->artisan('core:module:clean', [
            'module' => 'System',
            '--force' => true,
        ])
            ->expectsOutputToContain('Module clean completed.')
            ->assertExitCode(0);

        self::assertDirectoryDoesNotExist($modulePath);
        self::assertStringNotContainsString('SystemServiceProvider', $filesystem->get($bootstrapPath));
        self::assertStringContainsString('IAMServiceProvider', $filesystem->get($bootstrapPath));
        self::assertNotEmpty(glob($basePath.'/module-backup-before-clean-system-*.zip') ?: []);
    }

    public function test_command_fails_when_module_is_missing(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-clean-command-missing-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->ensureDirectoryExists($basePath.'/app/Modules');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $this->app->bind(ModuleDirectoryBackupArchiverInterface::class, static fn () => new ZipModuleDirectoryBackupArchiver($filesystem));
        $this->app->bind(ModuleDirectoryCleaner::class, static fn () => new ModuleDirectoryCleaner(
            files: $filesystem,
            archiver: new ZipModuleDirectoryBackupArchiver($filesystem),
            basePath: $basePath,
        ));
        $this->app->bind(CleanModuleCommand::class, fn () => new CleanModuleCommand($this->app->make(ModuleDirectoryCleaner::class)));

        $this->artisan('core:module:clean', [
            'module' => 'System',
            '--force' => true,
        ])
            ->expectsOutputToContain('Module [System] tidak ditemukan.')
            ->assertExitCode(1);
    }

    protected function tearDown(): void
    {
        $filesystem = new Filesystem();

        foreach (glob(sys_get_temp_dir().'/module-clean-command-*') ?: [] as $path) {
            $filesystem->deleteDirectory($path);
        }

        parent::tearDown();
    }
}
