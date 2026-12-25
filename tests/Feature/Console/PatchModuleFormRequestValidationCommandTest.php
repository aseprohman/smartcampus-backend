<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\Patching\ModuleFormRequestValidationPatcher;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\FakeFillablePatchSchemaInspector;
use Tests\TestCase;

final class PatchModuleFormRequestValidationCommandTest extends TestCase
{
    public function test_command_reports_dry_run_summary(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/request-validation-command-dry-run-'.bin2hex(random_bytes(6));
        $requestDir = $basePath.'/app/Modules/Keuangan/Presentation/Http/Requests';
        $eloquentDir = $basePath.'/app/Modules/Keuangan/Infrastructure/Eloquent';

        $filesystem->ensureDirectoryExists($requestDir);
        $filesystem->ensureDirectoryExists($eloquentDir);

        $filesystem->put($eloquentDir.'/MBeasiswa.php', <<<'PHP'
<?php

namespace App\Modules\Keuangan\Infrastructure\Eloquent;

use Illuminate\Database\Eloquent\Model;

class MBeasiswa extends Model
{
    protected $table = 'm_beasiswa';
}
PHP);

        $filesystem->put($requestDir.'/StoreMBeasiswaRequest.php', <<<'PHP'
<?php

final class StoreMBeasiswaRequest
{
    public function rules(): array
    {
        return [
            'beasiswa' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}
PHP);

        $patcher = new ModuleFormRequestValidationPatcher(
            inspector: new FakeFillablePatchSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
        );

        $this->app->bind(ModuleFormRequestValidationPatcher::class, static fn () => $patcher);

        $this->artisan('core:request:patch-required', [
            'module' => 'Keuangan',
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('Form request validation patch completed.')
            ->expectsOutputToContain('written: 0')
            ->expectsOutputToContain('planned: 1')
            ->assertExitCode(0);
    }
}
