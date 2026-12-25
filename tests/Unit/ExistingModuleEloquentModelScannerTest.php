<?php

namespace Tests\Unit;

use App\Core\Application\Support\Scaffolding\ExistingModuleEloquentModelScanner;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Tests\TestCase;

final class ExistingModuleEloquentModelScannerTest extends TestCase
{
    public function test_scanner_reads_table_and_folder_metadata_from_existing_models(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/eloquent-model-scanner-'.bin2hex(random_bytes(6));

        $this->seedFile($filesystem, $basePath.'/app/Modules/HR/Infrastructure/Eloquent/HrJenis.php', <<<'PHP'
<?php

namespace App\Modules\HR\Infrastructure\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class HrJenis extends Model
{
    protected $table = 'hr_jenis';
}
PHP);

        $this->seedFile($filesystem, $basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php', <<<'PHP'
<?php

namespace App\Modules\HR\Infrastructure\Eloquent\Profile;

use Illuminate\Database\Eloquent\Model;

class HrBiodata extends Model
{
    protected string $table = 'public.hr_biodata';
}
PHP);

        $this->seedFile($filesystem, $basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/Contracts/ProfileContract.php', <<<'PHP'
<?php

namespace App\Modules\HR\Infrastructure\Eloquent\Profile\Contracts;

interface ProfileContract {}
PHP);

        $scanner = new ExistingModuleEloquentModelScanner($filesystem, $basePath);

        self::assertSame([
            [
                'table' => 'hr_jenis',
                'folder' => null,
                'path' => $basePath.'/app/Modules/HR/Infrastructure/Eloquent/HrJenis.php',
                'class' => 'HrJenis',
            ],
            [
                'table' => 'hr_biodata',
                'folder' => 'Profile',
                'path' => $basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php',
                'class' => 'HrBiodata',
            ],
        ], $scanner->scan('HR'));
    }

    public function test_scanner_fails_when_same_table_is_declared_more_than_once(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/eloquent-model-scanner-duplicate-'.bin2hex(random_bytes(6));

        $this->seedFile($filesystem, $basePath.'/app/Modules/HR/Infrastructure/Eloquent/HrJenis.php', <<<'PHP'
<?php

namespace App\Modules\HR\Infrastructure\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class HrJenis extends Model
{
    protected $table = 'hr_jenis';
}
PHP);

        $this->seedFile($filesystem, $basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrJenisReplica.php', <<<'PHP'
<?php

namespace App\Modules\HR\Infrastructure\Eloquent\Profile;

use Illuminate\Database\Eloquent\Model;

final class HrJenisReplica extends Model
{
    protected $table = 'public.hr_jenis';
}
PHP);

        $scanner = new ExistingModuleEloquentModelScanner($filesystem, $basePath);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ambigu');

        $scanner->scan('HR');
    }

    private function seedFile(Filesystem $filesystem, string $path, string $contents): void
    {
        $filesystem->ensureDirectoryExists(dirname($path));
        $filesystem->put($path, $contents);
    }
}
