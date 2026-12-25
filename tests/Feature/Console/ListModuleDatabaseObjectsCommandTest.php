<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\Programmability\DatabaseObjectIntrospectorInterface;
use App\Core\Application\Support\Programmability\DatabaseObjectPathResolver;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\FakeDatabaseObjectIntrospector;
use Tests\TestCase;

final class ListModuleDatabaseObjectsCommandTest extends TestCase
{
    public function test_command_writes_txt_and_json_to_repo_tmp_folder(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/db-object-list-command-'.bin2hex(random_bytes(6));

        $this->app->instance(Filesystem::class, $filesystem);
        $this->app->instance(DatabaseObjectPathResolver::class, new DatabaseObjectPathResolver($basePath));
        $this->app->bind(DatabaseObjectIntrospectorInterface::class, static fn () => new FakeDatabaseObjectIntrospector());

        $this->artisan('core:module:db-objects:list', [
            'module' => 'Keuangan',
            '--folder' => 'Beasiswa',
            '--connection' => 'pgsql',
            '--schema' => 'public',
        ])
            ->expectsOutputToContain('Database object list generated.')
            ->assertExitCode(0);

        $txtPath = $basePath.'/tmp/db-objects/Keuangan/Beasiswa/db_objects_public_ordered.txt';
        $jsonPath = $basePath.'/tmp/db-objects/Keuangan/Beasiswa/db_objects_public_ordered.json';

        self::assertFileExists($txtPath);
        self::assertFileExists($jsonPath);
        self::assertStringContainsString('[1] function public.fn_base_helper()', $filesystem->get($txtPath));
        self::assertStringContainsString('"manifest_number": 3', $filesystem->get($jsonPath));
    }
}
