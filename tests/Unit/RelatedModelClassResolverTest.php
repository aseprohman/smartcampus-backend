<?php

namespace Tests\Unit;

use App\Core\Application\Support\Scaffolding\RelatedModelClassResolver;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Tests\TestCase;

final class RelatedModelClassResolverTest extends TestCase
{
    public function test_it_resolves_model_by_table_from_existing_eloquent_file(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/related-model-resolver-'.bin2hex(random_bytes(6));
        $modelPath = $basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefData.php';

        $filesystem->ensureDirectoryExists(dirname($modelPath));
        $filesystem->put($modelPath, <<<'PHP'
<?php

namespace App\Modules\Master\Infrastructure\Eloquent\Global;

use Illuminate\Database\Eloquent\Model;

class MRefData extends Model
{
    protected string $table = 'm_ref_data';
}
PHP);

        $resolver = new RelatedModelClassResolver($filesystem, $basePath);
        $resolved = $resolver->resolve('m_ref_data', 'hr_biodata', 'id_ref_agama');

        self::assertSame('App\\Modules\\Master\\Infrastructure\\Eloquent\\Global\\MRefData', $resolved['model_fqcn']);
        self::assertSame('App\\Modules\\Master\\Infrastructure\\Eloquent\\Global', $resolved['model_namespace']);
        self::assertSame('MRefData', $resolved['model_short_name']);
    }

    public function test_it_throws_when_model_is_missing(): void
    {
        $resolver = new RelatedModelClassResolver(new Filesystem(), sys_get_temp_dir().'/related-model-resolver-missing-'.bin2hex(random_bytes(6)));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Relasi [id_ref_agama] pada tabel [hr_biodata] mengarah ke tabel [m_ref_data]');

        $resolver->resolve('m_ref_data', 'hr_biodata', 'id_ref_agama');
    }

    public function test_it_throws_when_multiple_models_target_the_same_table(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/related-model-resolver-ambiguous-'.bin2hex(random_bytes(6));
        $firstModelPath = $basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefData.php';
        $secondModelPath = $basePath.'/app/Modules/Shared/Infrastructure/Eloquent/Refs/MRefDataReplica.php';

        $filesystem->ensureDirectoryExists(dirname($firstModelPath));
        $filesystem->ensureDirectoryExists(dirname($secondModelPath));
        $filesystem->put($firstModelPath, <<<'PHP'
<?php

namespace App\Modules\Master\Infrastructure\Eloquent\Global;

use Illuminate\Database\Eloquent\Model;

class MRefData extends Model
{
    protected $table = 'm_ref_data';
}
PHP);
        $filesystem->put($secondModelPath, <<<'PHP'
<?php

namespace App\Modules\Shared\Infrastructure\Eloquent\Refs;

use Illuminate\Database\Eloquent\Model;

class MRefDataReplica extends Model
{
    protected $table = 'm_ref_data';
}
PHP);

        $resolver = new RelatedModelClassResolver($filesystem, $basePath);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ambigu');

        $resolver->resolve('m_ref_data', 'hr_biodata', 'id_ref_agama');
    }
}
