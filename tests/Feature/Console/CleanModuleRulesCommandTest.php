<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\Patching\ModuleRequestRuleCleaner;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

final class CleanModuleRulesCommandTest extends TestCase
{
    public function test_command_reports_written_summary(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/clean-module-rules-command-'.bin2hex(random_bytes(6));
        $requestDir = $basePath.'/app/Modules/Keuangan/Presentation/Http/Requests';

        $filesystem->ensureDirectoryExists($requestDir);
        $filesystem->put($requestDir.'/StoreMBeasiswaRequest.php', <<<'PHP'
<?php

final class StoreMBeasiswaRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function rules(): array
    {
        return [
            'id' => ['prohibited'],
            'created_at' => ['prohibited'],
            'updated_at' => ['prohibited'],
            'deleted_at' => ['prohibited'],
        ];
    }
}
PHP);

        $cleaner = new ModuleRequestRuleCleaner(
            files: $filesystem,
            basePath: $basePath,
        );

        $this->app->bind(ModuleRequestRuleCleaner::class, static fn () => $cleaner);

        $this->artisan('core:module:cleanrules', [
            'module' => 'Keuangan',
        ])
            ->expectsOutputToContain('Module request rule clean completed.')
            ->expectsOutputToContain('written: 1')
            ->assertExitCode(0);
    }

    public function test_command_reports_dry_run_summary(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/clean-module-rules-command-dry-run-'.bin2hex(random_bytes(6));
        $requestDir = $basePath.'/app/Modules/Keuangan/Presentation/Http/Requests';

        $filesystem->ensureDirectoryExists($requestDir);
        $filesystem->put($requestDir.'/UpdateMBeasiswaRequest.php', <<<'PHP'
<?php

final class UpdateMBeasiswaRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function rules(): array
    {
        return [
            'id' => ['prohibited'],
            'created_at' => ['prohibited'],
            'updated_at' => ['prohibited'],
            'deleted_at' => ['prohibited'],
        ];
    }
}
PHP);

        $cleaner = new ModuleRequestRuleCleaner(
            files: $filesystem,
            basePath: $basePath,
        );

        $this->app->bind(ModuleRequestRuleCleaner::class, static fn () => $cleaner);

        $this->artisan('core:module:cleanrules', [
            'module' => 'Keuangan',
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('planned: 1')
            ->assertExitCode(0);
    }

    public function test_command_fails_when_request_directory_is_missing(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/clean-module-rules-command-missing-'.bin2hex(random_bytes(6));

        $cleaner = new ModuleRequestRuleCleaner(
            files: $filesystem,
            basePath: $basePath,
        );

        $this->app->bind(ModuleRequestRuleCleaner::class, static fn () => $cleaner);

        $this->artisan('core:module:cleanrules', [
            'module' => 'Keuangan',
        ])
            ->expectsOutputToContain('Request directory for module [Keuangan] was not found.')
            ->assertExitCode(1);
    }
}
