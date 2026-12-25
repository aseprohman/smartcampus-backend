<?php

namespace Tests\Feature\Console;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

final class GenerateModuleDocsApiCommandTest extends TestCase
{
    public function test_command_generates_openapi_and_prints_swagger_ui_url(): void
    {
        $outputDir = sys_get_temp_dir().'/docsapi-command-'.bin2hex(random_bytes(6));

        $this->artisan('core:module:docsapi', [
            'namamodul' => 'IAM',
            '--output' => $outputDir,
            '--format' => 'json',
        ])
            ->expectsOutputToContain('Generating OpenAPI for module: IAM')
            ->expectsOutputToContain('Written: '.$outputDir.'/IAM.openapi.json')
            ->expectsOutputToContain('Swagger UI: /docs/IAM')
            ->expectsOutputToContain('Spec URL: /docs/spec/IAM')
            ->assertExitCode(0);

        self::assertFileExists($outputDir.'/IAM.openapi.json');
    }

    public function test_command_supports_all_modules_with_dry_run(): void
    {
        $this->artisan('core:module:docsapi', [
            '--all' => true,
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('Generating OpenAPI for module:')
            ->assertExitCode(0);
    }

    public function test_command_supports_merged_output_for_all_modules(): void
    {
        $outputDir = sys_get_temp_dir().'/docsapi-merge-'.bin2hex(random_bytes(6));

        $this->artisan('core:module:docsapi', [
            '--merge' => true,
            '--output' => $outputDir,
            '--format' => 'json',
        ])
            ->expectsOutputToContain('Generating merged OpenAPI for smartkampus')
            ->expectsOutputToContain('Written: '.$outputDir.'/smartkampus.openapi.json')
            ->expectsOutputToContain('Swagger UI: /docs/smartkampus')
            ->expectsOutputToContain('Spec URL: /docs/spec/smartkampus')
            ->assertExitCode(0);

        self::assertFileExists($outputDir.'/smartkampus.openapi.json');
    }

    public function test_old_command_name_is_not_available_anymore(): void
    {
        self::assertArrayNotHasKey('make:module-openapi', app(Kernel::class)->all());
    }

    protected function tearDown(): void
    {
        $filesystem = new Filesystem();

        foreach (glob(sys_get_temp_dir().'/docsapi-command-*') ?: [] as $path) {
            $filesystem->deleteDirectory($path);
        }

        foreach (glob(sys_get_temp_dir().'/docsapi-merge-*') ?: [] as $path) {
            $filesystem->deleteDirectory($path);
        }

        parent::tearDown();
    }
}
