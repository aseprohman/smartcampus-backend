<?php

namespace Tests\Unit;

use App\Core\Application\Support\Patching\ModuleEloquentFillablePatcher;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\FakeFillablePatchSchemaInspector;
use Tests\TestCase;

final class ModuleEloquentFillablePatcherTest extends TestCase
{
    public function test_it_replaces_guarded_with_fillable_from_schema(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/eloquent-fillable-patcher-'.bin2hex(random_bytes(6));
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

    protected $hidden = [];
}
PHP);

        $patcher = new ModuleEloquentFillablePatcher(
            inspector: new FakeFillablePatchSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
        );

        $result = $patcher->patchModule('Keuangan');

        self::assertCount(1, $result->written);

        $contents = $filesystem->get($modelDirectory.'/MBeasiswa.php');
        self::assertStringContainsString('protected $fillable = [', $contents);
        self::assertStringContainsString("'beasiswa',", $contents);
        self::assertStringContainsString("'id_jenis_beasiswa',", $contents);
        self::assertStringContainsString("'is_active',", $contents);
        self::assertStringNotContainsString('protected $guarded = [];', $contents);
        self::assertStringNotContainsString("'id',", $contents);
        self::assertStringNotContainsString("'created_at',", $contents);
        self::assertStringNotContainsString("'updated_at',", $contents);
        self::assertStringNotContainsString("'deleted_at',", $contents);
    }

    public function test_it_only_plans_changes_for_dry_run(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/eloquent-fillable-patcher-dry-run-'.bin2hex(random_bytes(6));
        $modelDirectory = $basePath.'/app/Modules/Keuangan/Infrastructure/Eloquent';

        $filesystem->ensureDirectoryExists($modelDirectory);
        $original = <<<'PHP'
<?php

namespace App\Modules\Keuangan\Infrastructure\Eloquent;

use Illuminate\Database\Eloquent\Model;

class MJenisBeasiswa extends Model
{
    protected $table = 'm_jenis_beasiswa';

    protected $guarded = [];
}
PHP;
        $filesystem->put($modelDirectory.'/MJenisBeasiswa.php', $original);

        $patcher = new ModuleEloquentFillablePatcher(
            inspector: new FakeFillablePatchSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
        );

        $result = $patcher->patchModule('Keuangan', true);

        self::assertCount(1, $result->planned);
        self::assertSame($original, $filesystem->get($modelDirectory.'/MJenisBeasiswa.php'));
    }
}
