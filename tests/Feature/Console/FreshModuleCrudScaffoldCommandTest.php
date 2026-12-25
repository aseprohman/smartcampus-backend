<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldFreshResetter;
use App\Core\Application\Support\Scaffolding\ModuleDirectoryBackupArchiverInterface;
use App\Core\Application\Support\Scaffolding\ZipModuleDirectoryBackupArchiver;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

final class FreshModuleCrudScaffoldCommandTest extends TestCase
{
    public function test_command_dry_run_only_plans_backup_and_deletion(): void
    {
        [$filesystem, $basePath] = $this->prepareFixtureProject();

        $this->bindFreshResetter($filesystem, $basePath, new ZipModuleDirectoryBackupArchiver(new Filesystem()));

        $this->artisan('core:module:scaffold:fresh', ['--dry-run' => true])
            ->expectsOutputToContain('Scaffold fresh completed.')
            ->expectsOutputToContain('backup zip:')
            ->expectsOutputToContain('deleted modules: 0')
            ->expectsOutputToContain('[module] Akademik')
            ->expectsOutputToContain('[planned] '.$basePath.'/bootstrap/providers.php')
            ->assertExitCode(0);

        self::assertDirectoryExists($basePath.'/app/Modules/IAM');
        self::assertDirectoryExists($basePath.'/app/Modules/Master');
        self::assertDirectoryExists($basePath.'/app/Modules/Shared');
        self::assertSame([], glob($basePath.'/modules-backup-before-scaffold-fresh-*.zip') ?: []);
        self::assertStringContainsString('App\\Modules\\Master\\Infrastructure\\MasterServiceProvider::class,', $filesystem->get($basePath.'/bootstrap/providers.php'));
    }

    public function test_command_creates_zip_backup_deletes_modules_and_cleans_bootstrap_providers(): void
    {
        [$filesystem, $basePath] = $this->prepareFixtureProject();

        $this->bindFreshResetter($filesystem, $basePath, new ZipModuleDirectoryBackupArchiver(new Filesystem()));

        $this->artisan('core:module:scaffold:fresh', ['--force' => true])
            ->expectsOutputToContain('Scaffold fresh completed.')
            ->expectsOutputToContain('deleted modules: 6')
            ->expectsOutputToContain('deleted paths: 6')
            ->expectsOutputToContain('updated files: 1')
            ->assertExitCode(0);

        self::assertDirectoryExists($basePath.'/app/Modules/IAM');
        self::assertDirectoryDoesNotExist($basePath.'/app/Modules/Akademik');
        self::assertDirectoryDoesNotExist($basePath.'/app/Modules/HR');
        self::assertDirectoryDoesNotExist($basePath.'/app/Modules/Identitas');
        self::assertDirectoryDoesNotExist($basePath.'/app/Modules/Keuangan');
        self::assertDirectoryDoesNotExist($basePath.'/app/Modules/Master');
        self::assertDirectoryDoesNotExist($basePath.'/app/Modules/Shared');

        $zipPaths = glob($basePath.'/modules-backup-before-scaffold-fresh-*.zip') ?: [];
        self::assertCount(1, $zipPaths);

        $zip = new ZipArchive();
        self::assertTrue($zip->open($zipPaths[0]) === true);

        $entries = [];
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entries[] = $zip->getNameIndex($index);
        }

        $zip->close();

        self::assertContains('app/Modules/Master/Infrastructure/MasterServiceProvider.php', $entries);
        self::assertContains('app/Modules/Shared/Infrastructure/SharedServiceProvider.php', $entries);
        self::assertNotContains('app/Modules/IAM/Infrastructure/IAMServiceProvider.php', $entries);

        $providers = $filesystem->get($basePath.'/bootstrap/providers.php');

        self::assertStringContainsString('App\\Core\\Infrastructure\\Providers\\CoreServiceProvider::class,', $providers);
        self::assertStringContainsString('App\\Modules\\IAM\\Infrastructure\\IAMServiceProvider::class,', $providers);
        self::assertStringContainsString('App\\Providers\\AppServiceProvider::class,', $providers);
        self::assertStringContainsString('App\\Providers\\HorizonServiceProvider::class,', $providers);
        self::assertStringContainsString('App\\Core\\Infrastructure\\Providers\\CoreDevToolsServiceProvider::class', $providers);
        self::assertStringNotContainsString('App\\Modules\\Master\\Infrastructure\\MasterServiceProvider::class,', $providers);
        self::assertStringNotContainsString('App\\Modules\\Identitas\\Infrastructure\\IdentitasServiceProvider::class,', $providers);
        self::assertStringNotContainsString('App\\Modules\\Keuangan\\Infrastructure\\KeuanganServiceProvider::class,', $providers);
        self::assertStringNotContainsString('App\\Modules\\Akademik\\Infrastructure\\AkademikServiceProvider::class,', $providers);
    }

    public function test_command_is_safe_to_rerun_after_modules_have_already_been_removed(): void
    {
        [$filesystem, $basePath] = $this->prepareFixtureProject();

        $this->bindFreshResetter($filesystem, $basePath, new ZipModuleDirectoryBackupArchiver(new Filesystem()));

        $this->artisan('core:module:scaffold:fresh', ['--force' => true])->assertExitCode(0);

        $this->bindFreshResetter($filesystem, $basePath, new ZipModuleDirectoryBackupArchiver(new Filesystem()));

        $this->artisan('core:module:scaffold:fresh', ['--force' => true])
            ->expectsOutputToContain('Scaffold fresh completed.')
            ->expectsOutputToContain('deleted modules: 0')
            ->expectsOutputToContain('[skipped] '.$basePath.'/app/Modules')
            ->assertExitCode(0);
    }

    public function test_command_does_not_delete_anything_when_zip_backup_creation_fails(): void
    {
        [$filesystem, $basePath] = $this->prepareFixtureProject();

        $this->bindFreshResetter($filesystem, $basePath, new FreshResetterFailingArchiver());

        $this->artisan('core:module:scaffold:fresh', ['--force' => true])
            ->expectsOutputToContain('Gagal membuat backup ZIP.')
            ->assertExitCode(1);

        self::assertDirectoryExists($basePath.'/app/Modules/Master');
        self::assertDirectoryExists($basePath.'/app/Modules/Shared');
        self::assertSame([], glob($basePath.'/modules-backup-before-scaffold-fresh-*.zip') ?: []);
        self::assertStringContainsString('App\\Modules\\Master\\Infrastructure\\MasterServiceProvider::class,', $filesystem->get($basePath.'/bootstrap/providers.php'));
    }

    public function test_command_requires_force_when_not_running_in_dry_run_mode(): void
    {
        [$filesystem, $basePath] = $this->prepareFixtureProject();

        $this->bindFreshResetter($filesystem, $basePath, new ZipModuleDirectoryBackupArchiver(new Filesystem()));

        $this->artisan('core:module:scaffold:fresh')
            ->expectsOutputToContain('Gunakan --force untuk mengeksekusi reset massal atau --dry-run untuk preview.')
            ->assertExitCode(1);

        self::assertDirectoryExists($basePath.'/app/Modules/Master');
        self::assertSame([], glob($basePath.'/modules-backup-before-scaffold-fresh-*.zip') ?: []);
    }

    /**
     * @return array{Filesystem, string}
     */
    private function prepareFixtureProject(): array
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-fresh-reset-'.bin2hex(random_bytes(6));

        $modules = ['Akademik', 'HR', 'IAM', 'Identitas', 'Keuangan', 'Master', 'Shared'];

        foreach ($modules as $module) {
            $providerPath = $basePath.'/app/Modules/'.$module.'/Infrastructure/'.$module.'ServiceProvider.php';
            $filesystem->ensureDirectoryExists(dirname($providerPath));
            $filesystem->put($providerPath, "<?php\n");
        }

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($basePath.'/bootstrap/providers.php', <<<'PHP'
<?php

$providers = [
    App\Core\Infrastructure\Providers\CoreServiceProvider::class,
    App\Modules\IAM\Infrastructure\IAMServiceProvider::class,
    App\Providers\AppServiceProvider::class,
    App\Providers\HorizonServiceProvider::class,
    App\Modules\Master\Infrastructure\MasterServiceProvider::class,
    App\Modules\Identitas\Infrastructure\IdentitasServiceProvider::class,
    App\Modules\Keuangan\Infrastructure\KeuanganServiceProvider::class,
    App\Modules\Akademik\Infrastructure\AkademikServiceProvider::class,
];

if (in_array($_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? 'production', ['local', 'testing'], true)) {
    return array_merge($providers, [
        App\Core\Infrastructure\Providers\CoreDevToolsServiceProvider::class,
    ]);
}

return $providers;
PHP);

        return [$filesystem, $basePath];
    }

    private function bindFreshResetter(Filesystem $filesystem, string $basePath, ModuleDirectoryBackupArchiverInterface $archiver): void
    {
        $resetter = new ModuleCrudScaffoldFreshResetter(
            files: $filesystem,
            archiver: $archiver,
            basePath: $basePath,
        );

        $this->app->bind(ModuleCrudScaffoldFreshResetter::class, static fn () => $resetter);
    }
}

final class FreshResetterFailingArchiver implements ModuleDirectoryBackupArchiverInterface
{
    public function create(string $destinationZipPath, array $directories, string $basePath): void
    {
        throw new RuntimeException('Gagal membuat backup ZIP.');
    }
}
