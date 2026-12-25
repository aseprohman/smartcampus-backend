<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\Programmability\DatabaseObjectIntrospectorInterface;
use App\Core\Application\Support\Programmability\DatabaseObjectPathResolver;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\FakeDatabaseObjectIntrospector;
use Tests\TestCase;

final class GenerateModuleDatabaseObjectMigrationsCommandTest extends TestCase
{
    public function test_command_generates_migrations_from_selected_numbers_and_auto_includes_dependencies(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/db-object-migrate-command-'.bin2hex(random_bytes(6));

        $this->app->instance(Filesystem::class, $filesystem);
        $this->app->instance(DatabaseObjectPathResolver::class, new DatabaseObjectPathResolver($basePath));
        $this->app->bind(DatabaseObjectIntrospectorInterface::class, static fn () => new FakeDatabaseObjectIntrospector());

        $this->artisan('core:module:db-objects:list', [
            'module' => 'Keuangan',
            '--folder' => 'Beasiswa',
            '--connection' => 'pgsql',
            '--schema' => 'public',
        ])->assertExitCode(0);

        $this->artisan('core:module:db-objects:migrate', [
            'module' => 'Keuangan',
            '--folder' => 'Beasiswa',
            '--numbers' => '2,3',
            '--schema' => 'public',
        ])
            ->expectsOutputToContain('auto included: 1')
            ->assertExitCode(0);

        $directory = $basePath.'/app/Modules/Keuangan/Infrastructure/Migrations/Beasiswa';
        $paths = glob($directory.'/*.php') ?: [];

        self::assertCount(3, $paths);
        self::assertTrue((bool) array_filter($paths, static fn (string $path): bool => str_contains($path, '_functions.php')));
        self::assertTrue((bool) array_filter($paths, static fn (string $path): bool => str_contains($path, '_procedures.php')));
        self::assertTrue((bool) array_filter($paths, static fn (string $path): bool => str_contains($path, '_triggers.php')));
        self::assertFileDoesNotExist($basePath.'/tmp/db-objects/Keuangan/Beasiswa/db_objects_public_ordered.txt');
        self::assertFileDoesNotExist($basePath.'/tmp/db-objects/Keuangan/Beasiswa/db_objects_public_ordered.json');
    }

    public function test_command_supports_dry_run_and_rejects_unknown_numbers(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/db-object-migrate-dry-run-'.bin2hex(random_bytes(6));

        $this->app->instance(Filesystem::class, $filesystem);
        $this->app->instance(DatabaseObjectPathResolver::class, new DatabaseObjectPathResolver($basePath));
        $this->app->bind(DatabaseObjectIntrospectorInterface::class, static fn () => new FakeDatabaseObjectIntrospector());

        $this->artisan('core:module:db-objects:list', [
            'module' => 'Keuangan',
            '--folder' => 'Beasiswa',
            '--connection' => 'pgsql',
            '--schema' => 'public',
        ])->assertExitCode(0);

        $this->artisan('core:module:db-objects:migrate', [
            'module' => 'Keuangan',
            '--folder' => 'Beasiswa',
            '--numbers' => '1-3',
            '--schema' => 'public',
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('[planned]')
            ->assertExitCode(0);

        $directory = $basePath.'/app/Modules/Keuangan/Infrastructure/Migrations/Beasiswa';
        self::assertSame([], glob($directory.'/*.php') ?: []);
        self::assertFileExists($basePath.'/tmp/db-objects/Keuangan/Beasiswa/db_objects_public_ordered.txt');
        self::assertFileExists($basePath.'/tmp/db-objects/Keuangan/Beasiswa/db_objects_public_ordered.json');

        $this->artisan('core:module:db-objects:migrate', [
            'module' => 'Keuangan',
            '--folder' => 'Beasiswa',
            '--numbers' => '99',
            '--schema' => 'public',
        ])
            ->expectsOutputToContain('Nomor object [99] tidak ditemukan di manifest.')
            ->assertExitCode(1);
    }
}
