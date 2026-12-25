<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\Patching\EloquentLabelPatchService;
use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

final class AddLabelToEloquentCommandTest extends TestCase
{
    public function test_command_reports_dry_run_summary(): void
    {
        [$filesystem, $basePath] = $this->makeFixtureProject();

        $patcher = new EloquentLabelPatchService(
            inspector: $this->makeSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
        );

        $this->app->bind(EloquentLabelPatchService::class, static fn () => $patcher);

        $this->artisan('core:module:addlabel', [
            '--tabel' => 'm_perguruan_tinggi',
            '--field' => 'kode-nama_pt',
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('Eloquent label patch completed.')
            ->expectsOutputToContain('written: 0')
            ->expectsOutputToContain('planned: 2')
            ->assertExitCode(0);
    }

    public function test_command_patches_model_and_resource_incrementally(): void
    {
        [$filesystem, $basePath, $modelPath, $resourcePath] = $this->makeFixtureProject(
            modelContents: <<<'PHP'
<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Master;

use Illuminate\Database\Eloquent\Model;

class MPerguruanTinggi extends Model
{
    protected $table = 'm_perguruan_tinggi';

    protected $hidden = [];

    protected $appends = [
        'existing_value',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
PHP,
            resourceContents: <<<'PHP'
<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Master;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MPerguruanTinggiResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'kode' => $this->resource->kode,
            'created_at' => $this->resource->created_at,
        ];
    }
}
PHP,
        );

        $patcher = new EloquentLabelPatchService(
            inspector: $this->makeSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
        );

        $this->app->bind(EloquentLabelPatchService::class, static fn () => $patcher);

        $this->artisan('core:module:addlabel', [
            '--tabel' => 'm_perguruan_tinggi',
            '--field' => 'kode-nama_pt',
        ])->assertExitCode(0);

        $modelContents = $filesystem->get($modelPath);
        $resourceContents = $filesystem->get($resourcePath);

        $this->assertStringContainsString("'existing_value',", $modelContents);
        $this->assertStringContainsString("'label',", $modelContents);
        $this->assertSame(1, substr_count($modelContents, "'label',"));
        $this->assertStringContainsString("return \$this->kode . ' - ' . \$this->nama_pt;", $modelContents);
        $this->assertStringContainsString("'label' => \$this->resource->label,", $resourceContents);
        $this->assertStringContainsString("'created_at' => \$this->resource->created_at,", $resourceContents);
        $this->assertLessThan(
            strpos($resourceContents, "'created_at' => \$this->resource->created_at,"),
            strpos($resourceContents, "'label' => \$this->resource->label,"),
        );
    }

    public function test_command_replaces_existing_accessor_and_does_not_duplicate_resource_label(): void
    {
        [$filesystem, $basePath, $modelPath, $resourcePath] = $this->makeFixtureProject(
            modelContents: <<<'PHP'
<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Master;

use Illuminate\Database\Eloquent\Model;

class MPerguruanTinggi extends Model
{
    protected $table = 'm_perguruan_tinggi';

    protected $fillable = ['kode', 'nama_pt'];

    public function getLabelAttribute()
    {
        return $this->nama_pt;
    }
}
PHP,
            resourceContents: <<<'PHP'
<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Master;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MPerguruanTinggiResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'label' => $this->resource->label,
            'created_at' => $this->resource->created_at,
        ];
    }
}
PHP,
        );

        $patcher = new EloquentLabelPatchService(
            inspector: $this->makeSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
        );

        $this->app->bind(EloquentLabelPatchService::class, static fn () => $patcher);

        $this->artisan('core:module:addlabel', [
            '--tabel' => 'm_perguruan_tinggi',
            '--field' => 'kode-nama_pt',
        ])->assertExitCode(0);

        $modelContents = $filesystem->get($modelPath);
        $resourceContents = $filesystem->get($resourcePath);

        $this->assertStringNotContainsString("return \$this->nama_pt;", $modelContents);
        $this->assertStringContainsString("return \$this->kode . ' - ' . \$this->nama_pt;", $modelContents);
        $this->assertSame(1, substr_count($resourceContents, "'label' => \$this->resource->label,"));
    }

    public function test_command_fails_when_table_is_missing_from_physical_schema(): void
    {
        [$filesystem, $basePath] = $this->makeFixtureProject();

        $patcher = new EloquentLabelPatchService(
            inspector: $this->makeSchemaInspector([]),
            files: $filesystem,
            basePath: $basePath,
        );

        $this->app->bind(EloquentLabelPatchService::class, static fn () => $patcher);

        $this->artisan('core:module:addlabel', [
            '--tabel' => 'm_perguruan_tinggi',
            '--field' => 'kode-nama_pt',
        ])
            ->expectsOutputToContain('Tabel [m_perguruan_tinggi] tidak ditemukan di schema fisik database aktif.')
            ->assertExitCode(1);
    }

    public function test_command_fails_when_table_has_no_matching_model(): void
    {
        [$filesystem, $basePath] = $this->makeFixtureProject();

        $patcher = new EloquentLabelPatchService(
            inspector: $this->makeSchemaInspector([
                'm_tidak_ada' => ['kode', 'nama_pt'],
            ]),
            files: $filesystem,
            basePath: $basePath,
        );

        $this->app->bind(EloquentLabelPatchService::class, static fn () => $patcher);

        $this->artisan('core:module:addlabel', [
            '--tabel' => 'm_tidak_ada',
            '--field' => 'kode-nama_pt',
        ])
            ->expectsOutputToContain('No Eloquent model found for table [m_tidak_ada].')
            ->assertExitCode(1);
    }

    public function test_command_fails_when_table_is_ambiguous(): void
    {
        [$filesystem, $basePath] = $this->makeFixtureProject();

        $filesystem->ensureDirectoryExists($basePath.'/app/Modules/Tenant/Infrastructure/Eloquent/Master');
        $filesystem->put($basePath.'/app/Modules/Tenant/Infrastructure/Eloquent/Master/MPerguruanTinggi.php', <<<'PHP'
<?php

namespace App\Modules\Tenant\Infrastructure\Eloquent\Master;

use Illuminate\Database\Eloquent\Model;

class MPerguruanTinggi extends Model
{
    protected $table = 'm_perguruan_tinggi';
}
PHP);

        $patcher = new EloquentLabelPatchService(
            inspector: $this->makeSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
        );

        $this->app->bind(EloquentLabelPatchService::class, static fn () => $patcher);

        $this->artisan('core:module:addlabel', [
            '--tabel' => 'm_perguruan_tinggi',
            '--field' => 'kode-nama_pt',
        ])
            ->expectsOutputToContain('Eloquent model for table [m_perguruan_tinggi] is ambiguous:')
            ->assertExitCode(1);
    }

    public function test_command_fails_when_resource_is_not_found(): void
    {
        [$filesystem, $basePath, , $resourcePath] = $this->makeFixtureProject();
        $filesystem->delete($resourcePath);

        $patcher = new EloquentLabelPatchService(
            inspector: $this->makeSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
        );

        $this->app->bind(EloquentLabelPatchService::class, static fn () => $patcher);

        $this->artisan('core:module:addlabel', [
            '--tabel' => 'm_perguruan_tinggi',
            '--field' => 'kode-nama_pt',
        ])
            ->expectsOutputToContain('Resource [MPerguruanTinggiResource.php] for model [MPerguruanTinggi] was not found.')
            ->assertExitCode(1);
    }

    public function test_command_fails_when_field_token_is_invalid(): void
    {
        [$filesystem, $basePath] = $this->makeFixtureProject();

        $patcher = new EloquentLabelPatchService(
            inspector: $this->makeSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
        );

        $this->app->bind(EloquentLabelPatchService::class, static fn () => $patcher);

        $this->artisan('core:module:addlabel', [
            '--tabel' => 'm_perguruan_tinggi',
            '--field' => 'kode-1nama',
        ])
            ->expectsOutputToContain('Invalid field token [1nama].')
            ->assertExitCode(1);
    }

    public function test_command_fails_when_field_is_missing_from_physical_schema(): void
    {
        [$filesystem, $basePath] = $this->makeFixtureProject();

        $patcher = new EloquentLabelPatchService(
            inspector: $this->makeSchemaInspector([
                'm_perguruan_tinggi' => ['kode'],
            ]),
            files: $filesystem,
            basePath: $basePath,
        );

        $this->app->bind(EloquentLabelPatchService::class, static fn () => $patcher);

        $this->artisan('core:module:addlabel', [
            '--tabel' => 'm_perguruan_tinggi',
            '--field' => 'kode-nama_pt',
        ])
            ->expectsOutputToContain('Field [nama_pt] tidak ditemukan pada tabel [m_perguruan_tinggi] di schema fisik database aktif.')
            ->assertExitCode(1);
    }

    /**
     * @return array{0:Filesystem,1:string,2:string,3:string}
     */
    private function makeFixtureProject(?string $modelContents = null, ?string $resourceContents = null): array
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/eloquent-label-command-'.bin2hex(random_bytes(6));
        $modelDir = $basePath.'/app/Modules/Akademik/Infrastructure/Eloquent/Master';
        $resourceDir = $basePath.'/app/Modules/Akademik/Presentation/Http/Resources/Master';
        $modelPath = $modelDir.'/MPerguruanTinggi.php';
        $resourcePath = $resourceDir.'/MPerguruanTinggiResource.php';

        $filesystem->ensureDirectoryExists($modelDir);
        $filesystem->ensureDirectoryExists($resourceDir);

        $filesystem->put($modelPath, $modelContents ?? <<<'PHP'
<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Master;

use Illuminate\Database\Eloquent\Model;

class MPerguruanTinggi extends Model
{
    protected $table = 'm_perguruan_tinggi';

    protected $fillable = ['kode', 'nama_pt'];
}
PHP);

        $filesystem->put($resourcePath, $resourceContents ?? <<<'PHP'
<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Master;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MPerguruanTinggiResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'created_at' => $this->resource->created_at,
        ];
    }
}
PHP);

        return [$filesystem, $basePath, $modelPath, $resourcePath];
    }

    /**
     * @param array<string, array<int, string>>|null $tables
     */
    private function makeSchemaInspector(?array $tables = null): SchemaInspectorInterface
    {
        $tables ??= [
            'm_perguruan_tinggi' => ['id', 'kode', 'nama_pt', 'created_at'],
        ];

        return new class($tables) implements SchemaInspectorInterface
        {
            /**
             * @param array<string, array<int, string>> $tables
             */
            public function __construct(
                private readonly array $tables,
            ) {}

            public function inspectTable(string $table, ?string $connection = null): array
            {
                $table = $this->normalizeTable($table);

                return [
                    'table' => $table,
                    'columns' => array_map(
                        static fn (string $column): array => ['name' => $column],
                        $this->tables[$table] ?? [],
                    ),
                    'indexes' => [],
                    'foreign_keys' => [],
                ];
            }

            public function getTableListing(?string $connection = null): array
            {
                return array_keys($this->tables);
            }

            public function hasTable(string $table, ?string $connection = null): bool
            {
                return array_key_exists($this->normalizeTable($table), $this->tables);
            }

            public function hasColumn(string $table, string $column, ?string $connection = null): bool
            {
                return in_array($column, $this->tables[$this->normalizeTable($table)] ?? [], true);
            }

            private function normalizeTable(string $table): string
            {
                return str_contains($table, '.')
                    ? (string) substr($table, strrpos($table, '.') + 1)
                    : $table;
            }
        };
    }
}
