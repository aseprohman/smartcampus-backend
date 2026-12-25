<?php

namespace Tests\Unit;

use App\Core\Application\Support\Scaffolding\CrudScaffoldV3Options;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV3Generator;
use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

final class ModuleEloquentOnlyGeneratorTest extends TestCase
{
    public function test_it_generates_only_eloquent_models_with_folder_override(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-only-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new EloquentOnlyFakeSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $result = $generator->generateEloquentOnly(new CrudScaffoldV3Options(
            module: 'Akademik',
            tables: ['public.krs', 'public.krs_detail'],
            folder: 'Referensi',
        ));

        self::assertCount(2, $result->written);
        self::assertFileExists($basePath.'/app/Modules/Akademik/Infrastructure/Eloquent/Referensi/Krs.php');
        self::assertFileExists($basePath.'/app/Modules/Akademik/Infrastructure/Eloquent/Referensi/KrsDetail.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Akademik/Presentation/Http/Controllers');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Akademik/Presentation/Routes/api.php');

        $modelContents = $filesystem->get($basePath.'/app/Modules/Akademik/Infrastructure/Eloquent/Referensi/Krs.php');
        self::assertStringContainsString('namespace App\\Modules\\Akademik\\Infrastructure\\Eloquent\\Referensi;', $modelContents);
        self::assertStringContainsString('class Krs extends Model', $modelContents);
        self::assertStringContainsString("protected \$table = 'krs';", $modelContents);
        self::assertStringContainsString("protected \$fillable = ['kode', 'status'];", $modelContents);

        $detailContents = $filesystem->get($basePath.'/app/Modules/Akademik/Infrastructure/Eloquent/Referensi/KrsDetail.php');
        self::assertStringContainsString('return $this->belongsTo(Krs::class, \'id_krs\', \'id\');', $detailContents);
        self::assertStringNotContainsString('use App\\Modules\\Akademik\\Infrastructure\\Eloquent\\Referensi\\Krs;', $detailContents);
    }

    public function test_it_imports_related_model_from_another_module_namespace(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-cross-module-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';
        $existingModelPath = $basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefData.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->ensureDirectoryExists(dirname($existingModelPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $filesystem->put($existingModelPath, <<<'PHP'
<?php

namespace App\Modules\Master\Infrastructure\Eloquent\Global;

use Illuminate\Database\Eloquent\Model;

class MRefData extends Model
{
    protected $table = 'm_ref_data';
}
PHP);

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new CrossModuleRelationSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $result = $generator->generateEloquentOnly(new CrudScaffoldV3Options(
            module: 'HR',
            tables: ['public.hr_biodata'],
            folder: 'Profile',
        ));

        self::assertCount(1, $result->written);
        $modelContents = $filesystem->get($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php');
        self::assertStringContainsString('use App\\Modules\\Master\\Infrastructure\\Eloquent\\Global\\MRefData;', $modelContents);
        self::assertStringContainsString('class HrBiodata extends Model', $modelContents);
        self::assertStringContainsString('return $this->belongsTo(MRefData::class, \'id_ref_agama\', \'id\');', $modelContents);
    }

    public function test_it_uses_literal_relation_method_names_without_singular_or_plural_heuristics(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-literal-relations-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        foreach ([
            $basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefData.php' => <<<'PHP'
<?php

namespace App\Modules\Master\Infrastructure\Eloquent\Global;

use Illuminate\Database\Eloquent\Model;

class MRefData extends Model
{
    protected $table = 'm_ref_data';
}
PHP,
            $basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrJenis.php' => <<<'PHP'
<?php

namespace App\Modules\HR\Infrastructure\Eloquent\Profile;

use Illuminate\Database\Eloquent\Model;

class HrJenis extends Model
{
    protected $table = 'hr_jenis';
}
PHP,
            $basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrPendidikanTinggi.php' => <<<'PHP'
<?php

namespace App\Modules\HR\Infrastructure\Eloquent\Profile;

use Illuminate\Database\Eloquent\Model;

class HrPendidikanTinggi extends Model
{
    protected $table = 'hr_pendidikan_tinggi';
}
PHP,
        ] as $path => $contents) {
            $filesystem->ensureDirectoryExists(dirname($path));
            $filesystem->put($path, $contents);
        }

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new LiteralRelationMethodSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $generator->generateEloquentOnly(new CrudScaffoldV3Options(
            module: 'HR',
            tables: ['public.hr_biodata'],
            folder: 'Profile',
        ));

        $modelContents = $filesystem->get($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php');
        self::assertStringContainsString('public function hrJenis(): BelongsTo', $modelContents);
        self::assertStringContainsString('public function refJenisIdentitas(): BelongsTo', $modelContents);
        self::assertStringContainsString('public function hrPendidikanTinggi(): HasMany', $modelContents);
        self::assertStringNotContainsString('public function hrJeni(): BelongsTo', $modelContents);
        self::assertStringNotContainsString('public function refJenisIdentita(): BelongsTo', $modelContents);
        self::assertStringNotContainsString('public function hrPendidikanTinggis(): HasMany', $modelContents);
    }

    public function test_it_fails_fast_when_related_model_namespace_cannot_be_resolved(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-missing-related-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new CrossModuleRelationSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Relasi [id_ref_agama] pada tabel [hr_biodata] mengarah ke tabel [m_ref_data]');

        $generator->generateEloquentOnly(new CrudScaffoldV3Options(
            module: 'HR',
            tables: ['public.hr_biodata'],
            folder: 'Profile',
        ));
    }
}

final class EloquentOnlyFakeSchemaInspector implements SchemaInspectorInterface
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
        $schema = $this->inspectTable($table, $connection);

        foreach ($schema['columns'] as $definedColumn) {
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

final class CrossModuleRelationSchemaInspector implements SchemaInspectorInterface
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

final class LiteralRelationMethodSchemaInspector implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        $table = $this->normalizeTable($table);

        return match ($table) {
            'hr_biodata' => [
                'table' => 'hr_biodata',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'id_hr_jenis', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_ref_jenis_identitas', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'hr_biodata_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'hr_biodata_hr_jenis_fk',
                        'columns' => ['id_hr_jenis'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'hr_jenis',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'set null',
                    ],
                    [
                        'name' => 'hr_biodata_ref_jenis_identitas_fk',
                        'columns' => ['id_ref_jenis_identitas'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'm_ref_data',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'set null',
                    ],
                ],
            ],
            'hr_pendidikan_tinggi' => [
                'table' => 'hr_pendidikan_tinggi',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'id_hr_biodata', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'hr_pendidikan_tinggi_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'hr_pendidikan_tinggi_biodata_fk',
                        'columns' => ['id_hr_biodata'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'hr_biodata',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'cascade',
                    ],
                ],
            ],
            default => throw new \RuntimeException('Unknown table ['.$table.']'),
        };
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['hr_biodata', 'hr_pendidikan_tinggi'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return in_array($this->normalizeTable($table), ['hr_biodata', 'hr_pendidikan_tinggi'], true);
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
