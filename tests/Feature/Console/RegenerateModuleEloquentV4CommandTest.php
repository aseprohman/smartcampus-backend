<?php

namespace Tests\Feature\Console;

use App\Core\Application\Commands\RegenerateModuleEloquentV4Command;
use App\Core\Application\Support\Scaffolding\ExistingModuleEloquentModelScanner;
use App\Core\Application\Support\Scaffolding\InteractiveRecursiveDependencyResolver;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV4Generator;
use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

final class RegenerateModuleEloquentV4CommandTest extends TestCase
{
    public function test_command_regenerates_existing_models_grouped_by_folder(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-regenerate-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $this->seedFile($filesystem, $basePath.'/app/Modules/HR/Infrastructure/Eloquent/HrJenis.php', <<<'PHP'
<?php

namespace App\Modules\HR\Infrastructure\Eloquent;

use Illuminate\Database\Eloquent\Model;

class HrJenis extends Model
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
    protected $table = 'hr_biodata';
}
PHP);

        $this->seedFile($filesystem, $basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefData.php', <<<'PHP'
<?php

namespace App\Modules\Master\Infrastructure\Eloquent\Global;

use Illuminate\Database\Eloquent\Model;

class MRefData extends Model
{
    protected $table = 'm_ref_data';
}
PHP);

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new FeatureRegenerateSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);
        $this->bindRegenerateCommand($filesystem, $basePath, $generator);

        $this->artisan('core:module:eloquent:regenerate', [
            'module' => 'HR',
        ])
            ->expectsOutputToContain('Eloquent v4 regeneration completed.')
            ->expectsOutputToContain(' - detected models: 2')
            ->expectsOutputToContain(' - unique tables: 2')
            ->expectsOutputToContain(' - folder batches: 2')
            ->assertExitCode(0);

        $jenisContents = $filesystem->get($basePath.'/app/Modules/HR/Infrastructure/Eloquent/HrJenis.php');
        $biodataContents = $filesystem->get($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php');

        self::assertStringContainsString('class HrJenis extends Model', $jenisContents);
        self::assertStringContainsString('class HrBiodata extends Model', $biodataContents);
        self::assertStringContainsString('use App\\Modules\\HR\\Infrastructure\\Eloquent\\HrJenis;', $biodataContents);
        self::assertStringContainsString('use App\\Modules\\Master\\Infrastructure\\Eloquent\\Global\\MRefData;', $biodataContents);
        self::assertStringContainsString('public function hrJenis(): BelongsTo', $biodataContents);
        self::assertStringContainsString('public function refAgama(): BelongsTo', $biodataContents);
    }

    public function test_command_reports_missing_dependencies_without_prompting(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-regenerate-missing-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $this->seedFile($filesystem, $basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php', <<<'PHP'
<?php

namespace App\Modules\HR\Infrastructure\Eloquent\Profile;

use Illuminate\Database\Eloquent\Model;

class HrBiodata extends Model
{
    protected $table = 'hr_biodata';
}
PHP);

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new FeatureRegenerateMissingDependencySchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);
        $this->bindRegenerateCommand($filesystem, $basePath, $generator);

        $this->artisan('core:module:eloquent:regenerate', [
            'module' => 'HR',
        ])
            ->expectsOutputToContain('Eloquent v4 regeneration completed.')
            ->expectsOutputToContain('Failed dependencies:')
            ->expectsOutputToContain('[failed-dependency] m_ref_data')
            ->assertExitCode(0);

        $biodataContents = $filesystem->get($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php');

        self::assertStringNotContainsString('use App\\Modules\\Master\\Infrastructure\\Eloquent\\Global\\MRefData;', $biodataContents);
        self::assertStringNotContainsString('public function refAgama(): BelongsTo', $biodataContents);
    }

    public function test_command_avoids_duplicate_relation_methods_when_regenerated_again(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-regenerate-duplicate-relations-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $this->seedFile($filesystem, $basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefData.php', <<<'PHP'
<?php

namespace App\Modules\Master\Infrastructure\Eloquent\Global;

use Illuminate\Database\Eloquent\Model;

class MRefData extends Model
{
    protected $table = 'm_ref_data';
}
PHP);

        $this->seedFile($filesystem, $basePath.'/app/Modules/PMB/Infrastructure/Eloquent/Register/PmbCalon.php', <<<'PHP'
<?php

namespace App\Modules\PMB\Infrastructure\Eloquent\Register;

use Illuminate\Database\Eloquent\Model;

class PmbCalon extends Model
{
    protected $table = 'pmb_calon';
}
PHP);

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new FeatureRegenerateDuplicateRelationSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);
        $this->bindRegenerateCommand($filesystem, $basePath, $generator);

        $this->artisan('core:module:eloquent:regenerate', [
            'module' => 'Master',
        ])->assertExitCode(0);

        $this->artisan('core:module:eloquent:regenerate', [
            'module' => 'Master',
        ])->assertExitCode(0);

        $contents = $filesystem->get($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefData.php');

        self::assertSame(1, substr_count($contents, 'public function pmbCalon(): HasMany'));
        self::assertSame(1, substr_count($contents, 'public function pmbCalonByRefJenisIdentitas(): HasMany'));
        self::assertStringContainsString("return \$this->hasMany(PmbCalon::class, 'id_ref_agama');", $contents);
        self::assertStringContainsString("return \$this->hasMany(PmbCalon::class, 'id_ref_jenis_identitas');", $contents);
    }

    private function seedFile(Filesystem $filesystem, string $path, string $contents): void
    {
        $filesystem->ensureDirectoryExists(dirname($path));
        $filesystem->put($path, $contents);
    }

    private function bindRegenerateCommand(Filesystem $filesystem, string $basePath, ModuleCrudScaffoldV4Generator $generator): void
    {
        $this->app->bind(ExistingModuleEloquentModelScanner::class, static fn () => new ExistingModuleEloquentModelScanner($filesystem, $basePath));
        $this->app->bind(RegenerateModuleEloquentV4Command::class, fn () => new RegenerateModuleEloquentV4Command(
            scanner: new ExistingModuleEloquentModelScanner($filesystem, $basePath),
            generator: $generator,
            dependencyResolver: $this->app->make(InteractiveRecursiveDependencyResolver::class),
        ));
    }
}

final class FeatureRegenerateSchemaInspector implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        $table = $this->normalizeTable($table);

        return match ($table) {
            'hr_jenis' => [
                'table' => 'hr_jenis',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama', 'type_name' => 'varchar', 'type' => 'character varying(100)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'hr_jenis_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
            'hr_biodata' => [
                'table' => 'hr_biodata',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama', 'type_name' => 'varchar', 'type' => 'character varying(100)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_hr_jenis', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_ref_agama', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'hr_biodata_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'hr_biodata_id_hr_jenis_foreign',
                        'columns' => ['id_hr_jenis'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'hr_jenis',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'set null',
                    ],
                    [
                        'name' => 'hr_biodata_id_ref_agama_foreign',
                        'columns' => ['id_ref_agama'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'm_ref_data',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'set null',
                    ],
                ],
            ],
            'm_ref_data' => [
                'table' => 'm_ref_data',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'label', 'type_name' => 'varchar', 'type' => 'character varying(100)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'm_ref_data_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
            default => throw new \RuntimeException('Unknown table ['.$table.']'),
        };
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['hr_biodata', 'hr_jenis', 'm_ref_data'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return in_array($this->normalizeTable($table), ['hr_biodata', 'hr_jenis', 'm_ref_data'], true);
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        foreach ($this->inspectTable($table, $connection)['columns'] as $definedColumn) {
            if (($definedColumn['name'] ?? null) === $column) {
                return true;
            }
        }

        return false;
    }

    private function normalizeTable(string $table): string
    {
        return str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;
    }
}

final class FeatureRegenerateMissingDependencySchemaInspector implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        $table = $this->normalizeTable($table);

        return match ($table) {
            'hr_biodata' => [
                'table' => 'hr_biodata',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama', 'type_name' => 'varchar', 'type' => 'character varying(100)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_ref_agama', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'hr_biodata_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'hr_biodata_id_ref_agama_foreign',
                        'columns' => ['id_ref_agama'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'm_ref_data',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'set null',
                    ],
                ],
            ],
            'm_ref_data' => [
                'table' => 'm_ref_data',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'label', 'type_name' => 'varchar', 'type' => 'character varying(100)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'm_ref_data_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
            default => throw new \RuntimeException('Unknown table ['.$table.']'),
        };
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['hr_biodata', 'm_ref_data'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return in_array($this->normalizeTable($table), ['hr_biodata', 'm_ref_data'], true);
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        foreach ($this->inspectTable($table, $connection)['columns'] as $definedColumn) {
            if (($definedColumn['name'] ?? null) === $column) {
                return true;
            }
        }

        return false;
    }

    private function normalizeTable(string $table): string
    {
        return str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;
    }
}

final class FeatureRegenerateDuplicateRelationSchemaInspector implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        $table = $this->normalizeTable($table);

        return match ($table) {
            'm_ref_data' => [
                'table' => 'm_ref_data',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'label', 'type_name' => 'varchar', 'type' => 'character varying(100)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'm_ref_data_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
            'pmb_calon' => [
                'table' => 'pmb_calon',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'id_ref_agama', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_ref_jenis_identitas', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'pmb_calon_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'pmb_calon_id_ref_agama_foreign',
                        'columns' => ['id_ref_agama'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'm_ref_data',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'set null',
                    ],
                    [
                        'name' => 'pmb_calon_id_ref_jenis_identitas_foreign',
                        'columns' => ['id_ref_jenis_identitas'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'm_ref_data',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'set null',
                    ],
                ],
            ],
            default => throw new \RuntimeException('Unknown table ['.$table.']'),
        };
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['m_ref_data', 'pmb_calon'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return in_array($this->normalizeTable($table), ['m_ref_data', 'pmb_calon'], true);
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        foreach ($this->inspectTable($table, $connection)['columns'] as $definedColumn) {
            if (($definedColumn['name'] ?? null) === $column) {
                return true;
            }
        }

        return false;
    }

    private function normalizeTable(string $table): string
    {
        return str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;
    }
}
