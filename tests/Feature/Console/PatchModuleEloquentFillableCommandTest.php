<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\Patching\ModuleEloquentFillablePatcher;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\FakeFillablePatchSchemaInspector;
use Tests\TestCase;

final class PatchModuleEloquentFillableCommandTest extends TestCase
{
    public function test_command_reports_dry_run_summary(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/eloquent-fillable-command-dry-run-'.bin2hex(random_bytes(6));
        $modelDirectory = $basePath.'/app/Modules/Keuangan/Infrastructure/Eloquent';

        $filesystem->ensureDirectoryExists($modelDirectory);
        $filesystem->put($modelDirectory.'/MBeasiswa.php', <<<'PHP'
<?php

namespace App\Modules\Keuangan\Infrastructure\Eloquent;

use Illuminate\Database\Eloquent\Model;

class MBeasiswa extends Model
{
    protected $table = 'm_beasiswa';

    protected $guarded = [];
}
PHP);

        $patcher = new ModuleEloquentFillablePatcher(
            inspector: new FakeFillablePatchSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
        );

        $this->app->bind(ModuleEloquentFillablePatcher::class, static fn () => $patcher);

        $this->artisan('core:eloquent:patch-fillable', [
            'module' => 'Keuangan',
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('Eloquent fillable patch completed.')
            ->expectsOutputToContain('written: 0')
            ->expectsOutputToContain('planned: 1')
            ->assertExitCode(0);
    }
}
