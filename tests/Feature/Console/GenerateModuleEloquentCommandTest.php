<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV3Generator;
use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

final class GenerateModuleEloquentCommandTest extends TestCase
{
    public function test_command_generates_eloquent_models_only_for_multiple_tables(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-command-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new FeatureEloquentOnlyFakeSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV3Generator::class, static fn () => $generator);

        $this->artisan('core:module:eloquent', [
            'module' => 'Akademik',
            '--folder' => 'Referensi',
            '--tabel' => ['krs,krs_detail'],
        ])
            ->expectsOutputToContain('Eloquent generation completed.')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Akademik/Infrastructure/Eloquent/Referensi/Krs.php');
        self::assertFileExists($basePath.'/app/Modules/Akademik/Infrastructure/Eloquent/Referensi/KrsDetail.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Akademik/Infrastructure/AkademikServiceProvider.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Akademik/Presentation/Routes/api.php');
    }

    public function test_command_fails_fast_when_related_model_cannot_be_resolved(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-command-fail-fast-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new FeatureCrossModuleRelationSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV3Generator::class, static fn () => $generator);

        $this->artisan('core:module:eloquent', [
            'module' => 'HR',
            '--folder' => 'Profile',
            '--tabel' => ['public.hr_biodata'],
        ])
            ->expectsOutputToContain('Relasi [id_ref_agama] pada tabel [hr_biodata] mengarah ke tabel [m_ref_data]')
            ->assertExitCode(1);
    }
}

final class FeatureEloquentOnlyFakeSchemaInspector implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        $table = $this->normalizeTable($table);

        return match ($table) {
            'krs' => [
                'table' => 'krs',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'kode', 'type_name' => 'varchar', 'type' => 'character varying(30)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'status', 'type_name' => 'varchar', 'type' => 'character varying(20)', 'nullable' => false, 'default' => "'draft'::character varying", 'auto_increment' => false],
                    ['name' => 'created_at', 'type_name' => 'timestamptz', 'type' => 'timestamp with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'updated_at', 'type_name' => 'timestamptz', 'type' => 'timestamp with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'deleted_at', 'type_name' => 'timestamptz', 'type' => 'timestamp with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'krs_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                    ['name' => 'krs_kode_unique', 'columns' => ['kode'], 'type' => 'btree', 'unique' => true, 'primary' => false],
                ],
                'foreign_keys' => [],
            ],
            'krs_detail' => [
                'table' => 'krs_detail',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'id_krs', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'mata_kuliah', 'type_name' => 'varchar', 'type' => 'character varying(100)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'sks', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => '0', 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'krs_detail_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'krs_detail_krs_fk',
                        'columns' => ['id_krs'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'krs',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'restrict',
                    ],
                ],
            ],
            default => throw new \RuntimeException('Unknown table ['.$table.']'),
        };
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['krs', 'krs_detail'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return in_array($this->normalizeTable($table), ['krs', 'krs_detail'], true);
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

final class FeatureCrossModuleRelationSchemaInspector implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        $table = $this->normalizeTable($table);

        return match ($table) {
            'hr_biodata' => [
                'table' => 'hr_biodata',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama_lengkap', 'type_name' => 'varchar', 'type' => 'character varying(255)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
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
                        'on_update' => 'no action',
                        'on_delete' => 'set null',
                    ],
                ],
            ],
            default => throw new \RuntimeException('Unknown table ['.$table.']'),
        };
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['hr_biodata'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return $this->normalizeTable($table) === 'hr_biodata';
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
