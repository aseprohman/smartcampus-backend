<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\Scaffolding\CrudScaffoldResetOptions;
use App\Core\Application\Support\Scaffolding\CrudScaffoldResetResult;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldResetter;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV4Generator;
use App\Core\Application\Support\Scaffolding\ScaffoldRoutePermissionCleaner;
use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

final class ResetModuleCrudScaffoldCommandTest extends TestCase
{
    public function test_command_resets_generated_scaffold_and_is_safe_to_rerun(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-reset-command-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedMasterProvinsiModel($filesystem, $basePath);

        $generator = new \App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV3Generator(
            inspector: new FeatureResetFakeMasterSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(\App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV3Generator::class, static fn () => $generator);

        $cleaner = new FeatureFakeScaffoldRoutePermissionCleaner();
        $resetter = new ModuleCrudScaffoldResetter(
            inspector: new FeatureResetFakeMasterSchemaInspector(),
            files: $filesystem,
            routePermissionCleaner: $cleaner,
            basePath: $basePath,
        );

        $this->app->bind(ModuleCrudScaffoldResetter::class, static fn () => $resetter);

        $this->artisan('core:module:scaffoldv3', [
            'module' => 'Master',
            '--table' => ['public.m_kota'],
            '--route' => 'wilayah/provinsi/kota',
            '--parent' => 'm_provinsi',
            '--folder' => 'Wilayah',
            '--force' => true,
        ])->assertExitCode(0);

        $this->artisan('core:module:reset', [
            'module' => 'Master',
            '--table' => 'public.m_kota',
            '--route' => 'wilayah/provinsi/kota',
            '--parent' => 'm_provinsi',
            '--folder' => 'Wilayah',
        ])
            ->expectsOutputToContain('Scaffold reset completed.')
            ->assertExitCode(0);

        self::assertFileDoesNotExist($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Wilayah/MKota.php');
        self::assertSame(['master.wilayah.provinsi.kota'], $cleaner->cleanedPrefixes);

        $this->artisan('core:module:reset', [
            'module' => 'Master',
            '--table' => 'public.m_kota',
            '--route' => 'wilayah/provinsi/kota',
            '--parent' => 'm_provinsi',
            '--folder' => 'Wilayah',
        ])
            ->expectsOutputToContain('Scaffold reset completed.')
            ->assertExitCode(0);

        $this->artisan('core:module:reset', [
            'module' => 'Master',
            '--table' => 'public.m_kota',
            '--route' => 'wilayah/provinsi/kota',
            '--parent' => 'm_provinsi',
            '--folder' => 'Wilayah',
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('Scaffold reset completed.')
            ->assertExitCode(0);
    }

    public function test_command_resets_hr_scaffold_without_related_model_resolver(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-reset-command-hr-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedHrBiodataScaffoldArtifacts($filesystem, $basePath);

        $cleaner = new FeatureFakeScaffoldRoutePermissionCleaner();
        $resetter = new ModuleCrudScaffoldResetter(
            inspector: new FeatureResetHrSchemaInspector(),
            files: $filesystem,
            routePermissionCleaner: $cleaner,
            basePath: $basePath,
        );

        $this->app->bind(ModuleCrudScaffoldResetter::class, static fn () => $resetter);

        $this->artisan('core:module:reset', [
            'module' => 'HR',
            '--table' => 'public.hr_biodata',
            '--route' => 'profile/biodata',
            '--folder' => 'Profile',
        ])
            ->expectsOutputToContain('Scaffold reset completed.')
            ->assertExitCode(0);

        self::assertFileDoesNotExist($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/Biodata.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php');
        self::assertSame(['hr.profile.biodata'], $cleaner->cleanedPrefixes);
    }

    public function test_command_resets_root_default_v4_scaffold_without_folder_option(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-reset-command-root-v4-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new FeatureResetAcademicRootSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $cleaner = new FeatureFakeScaffoldRoutePermissionCleaner();
        $resetter = new ModuleCrudScaffoldResetter(
            inspector: new FeatureResetAcademicRootSchemaInspector(),
            files: $filesystem,
            routePermissionCleaner: $cleaner,
            basePath: $basePath,
        );

        $this->app->bind(ModuleCrudScaffoldResetter::class, static fn () => $resetter);

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'Academic',
            '--table' => ['public.academic_students'],
            '--route' => 'students',
            '--force' => true,
        ])->assertExitCode(0);

        $this->artisan('core:module:reset', [
            'module' => 'Academic',
            '--table' => 'public.academic_students',
            '--route' => 'students',
        ])
            ->expectsOutputToContain('Scaffold reset completed.')
            ->assertExitCode(0);

        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Infrastructure/Eloquent/AcademicStudents.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Presentation/Http/Controllers/StudentsController.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Presentation/Routes/Students.php');
        self::assertSame(['academic.students'], $cleaner->cleanedPrefixes);
    }

    private function seedHrBiodataScaffoldArtifacts(Filesystem $filesystem, string $basePath): void
    {
        $moduleBase = $basePath.'/app/Modules/HR';
        $files = [
            $moduleBase.'/Infrastructure/Eloquent/Profile/Biodata.php' => "<?php\n",
            $moduleBase.'/Infrastructure/Eloquent/Profile/HrBiodata.php' => "<?php\n",
            $moduleBase.'/Domain/Contracts/Profile/HrBiodataRepositoryInterface.php' => "<?php\n",
            $moduleBase.'/Infrastructure/Repositories/Profile/EloquentHrBiodataRepository.php' => "<?php\n",
            $moduleBase.'/Application/Services/Profile/HrBiodataMutationService.php' => "<?php\n",
            $moduleBase.'/Presentation/Http/Resources/Profile/HrBiodataResource.php' => "<?php\n",
            $moduleBase.'/Presentation/Http/Controllers/Profile/BiodataController.php' => "<?php\n",
            $moduleBase.'/Presentation/Routes/Profile/Biodata.php' => "<?php\n",
            $moduleBase.'/Domain/Policies/Profile/HrBiodataPolicy.php' => "<?php\n",
            $moduleBase.'/Application/Queries/Profile/GetHrBiodataListQuery.php' => "<?php\n",
            $moduleBase.'/Application/Queries/Profile/GetHrBiodataDetailQuery.php' => "<?php\n",
            $moduleBase.'/Application/DTO/Profile/IndexBiodataData.php' => "<?php\n",
            $moduleBase.'/Presentation/Http/Requests/Profile/IndexBiodataRequest.php' => "<?php\n",
            $moduleBase.'/Application/DTO/Profile/CreateBiodataData.php' => "<?php\n",
            $moduleBase.'/Application/Actions/Profile/CreateHrBiodataAction.php' => "<?php\n",
            $moduleBase.'/Presentation/Http/Requests/Profile/StoreBiodataRequest.php' => "<?php\n",
            $moduleBase.'/Application/DTO/Profile/UpdateBiodataData.php' => "<?php\n",
            $moduleBase.'/Application/Actions/Profile/UpdateHrBiodataAction.php' => "<?php\n",
            $moduleBase.'/Presentation/Http/Requests/Profile/UpdateBiodataRequest.php' => "<?php\n",
            $moduleBase.'/Application/Actions/Profile/DeleteHrBiodataAction.php' => "<?php\n",
            $moduleBase.'/Application/Actions/Profile/UpdateHrBiodataStatusAction.php' => "<?php\n",
            $moduleBase.'/Application/DTO/Profile/BulkUpsertBiodataItemData.php' => "<?php\n",
            $moduleBase.'/Application/Actions/Profile/BulkUpsertHrBiodataAction.php' => "<?php\n",
            $moduleBase.'/Presentation/Http/Requests/Profile/BulkUpsertBiodataRequest.php' => "<?php\n",
            $moduleBase.'/Infrastructure/Migrations/Profile/2026_05_21_000000_create_hr_biodata_table.php' => "<?php\n",
            $moduleBase.'/Infrastructure/HRServiceProvider.php' => <<<'PHP'
<?php

use App\Modules\HR\Domain\Contracts\Profile\HrBiodataRepositoryInterface;
use App\Modules\HR\Application\Repositories\Profil\EloquentHrBiodataRepository;
use App\Modules\HR\Domain\Policies\Profile\HrBiodataPolicy;
use App\Modules\HR\Infrastructure\Eloquent\Profile\Biodata;
use App\Modules\HR\Infrastructure\Eloquent\Profile\HrBiodata;
PHP,
            $moduleBase.'/Presentation/Routes/api.php' => <<<'PHP'
<?php

require __DIR__.'/Profile/Biodata.php';
PHP,
        ];

        foreach ($files as $path => $contents) {
            $filesystem->ensureDirectoryExists(dirname($path));
            $filesystem->put($path, $contents);
        }
    }

    private function seedMasterProvinsiModel(Filesystem $filesystem, string $basePath): void
    {
        $path = $basePath.'/app/Modules/Support/Infrastructure/Eloquent/Wilayah/MProvinsi.php';
        $filesystem->ensureDirectoryExists(dirname($path));
        $filesystem->put($path, <<<'PHP'
<?php

namespace App\Modules\Support\Infrastructure\Eloquent\Wilayah;

use Illuminate\Database\Eloquent\Model;

class MProvinsi extends Model
{
    protected $table = 'm_provinsi';
}
PHP);
    }

    private function seedAcademicDepartmentModel(Filesystem $filesystem, string $basePath): void
    {
        $path = $basePath.'/app/Modules/Support/Infrastructure/Eloquent/Academic/Department.php';
        $filesystem->ensureDirectoryExists(dirname($path));
        $filesystem->put($path, <<<'PHP'
<?php

namespace App\Modules\Support\Infrastructure\Eloquent\Academic;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    protected $table = 'academic_departments';
}
PHP);
    }
}

final class FeatureFakeScaffoldRoutePermissionCleaner extends ScaffoldRoutePermissionCleaner
{
    /** @var array<int, string> */
    public array $cleanedPrefixes = [];

    /**
     * @param array<string, mixed> $metadata
     */
    public function clean(string $module, array $metadata, CrudScaffoldResetOptions $options, CrudScaffoldResetResult $result): void
    {
        $prefix = strtolower($module).'.'.strtolower((string) $metadata['permission_slug']);
        $this->cleanedPrefixes[] = $prefix;

        if ($options->dryRun) {
            $result->addPlanned('db:iam_routes_permissions:'.$prefix.'.*');

            return;
        }

        $result->addUpdated('db:iam_routes_permissions:'.$prefix.'.*');
    }
}

final class FeatureResetFakeMasterSchemaInspector implements SchemaInspectorInterface
{
    /**
     * @return array<string, array{table:string,columns:array<int, array<string, mixed>>,indexes:array<int, array<string, mixed>>,foreign_keys:array<int, array<string, mixed>>}>
     */
    private function schemas(): array
    {
        return [
            'm_provinsi' => [
                'table' => 'm_provinsi',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'provinsi', 'type_name' => 'varchar', 'type' => 'character varying(150)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'm_provinsi_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
            'm_kota' => [
                'table' => 'm_kota',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'kabkota', 'type_name' => 'varchar', 'type' => 'character varying(150)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_provinsi', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_feeder', 'type_name' => 'varchar', 'type' => 'character varying(50)', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'm_kota_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'm_kota_id_provinsi_foreign',
                        'columns' => ['id_provinsi'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'm_provinsi',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'cascade',
                    ],
                ],
            ],
        ];
    }

    public function inspectTable(string $table, ?string $connection = null): array
    {
        return $this->schemas()[$this->normalizeTable($table)];
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['public.m_provinsi', 'public.m_kota'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return array_key_exists($this->normalizeTable($table), $this->schemas());
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        foreach ($this->inspectTable($table, $connection)['columns'] as $item) {
            if ($item['name'] === $column) {
                return true;
            }
        }

        return false;
    }

    private function normalizeTable(string $table): string
    {
        return str_contains($table, '.')
            ? (string) substr($table, strrpos($table, '.') + 1)
            : $table;
    }
}

final class FeatureResetAcademicRootSchemaInspector implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        $table = $this->normalizeTable($table);

        return match ($table) {
            'academic_departments' => [
                'table' => 'academic_departments',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'name', 'type_name' => 'varchar', 'type' => 'character varying(150)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'academic_departments_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
            'academic_students' => [
                'table' => 'academic_students',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'student_number', 'type_name' => 'varchar', 'type' => 'character varying(32)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'name', 'type_name' => 'varchar', 'type' => 'character varying(150)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_academic_departments', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'created_at', 'type_name' => 'timestamptz', 'type' => 'timestamp with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'updated_at', 'type_name' => 'timestamptz', 'type' => 'timestamp with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'academic_students_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'academic_students_department_fk',
                        'columns' => ['id_academic_departments'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'academic_departments',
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
        return ['academic_departments', 'academic_students'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return in_array($this->normalizeTable($table), ['academic_departments', 'academic_students'], true);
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

final class FeatureResetHrSchemaInspector implements SchemaInspectorInterface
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
        return ['public.hr_biodata'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return $this->normalizeTable($table) === 'hr_biodata';
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        foreach ($this->inspectTable($table, $connection)['columns'] as $item) {
            if ($item['name'] === $column) {
                return true;
            }
        }

        return false;
    }

    private function normalizeTable(string $table): string
    {
        return str_contains($table, '.')
            ? (string) substr($table, strrpos($table, '.') + 1)
            : $table;
    }
}
