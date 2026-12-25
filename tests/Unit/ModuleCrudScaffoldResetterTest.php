<?php

namespace Tests\Unit;

use App\Core\Application\Support\Scaffolding\CrudScaffoldResetOptions;
use App\Core\Application\Support\Scaffolding\CrudScaffoldResetResult;
use App\Core\Application\Support\Scaffolding\CrudScaffoldV3Options;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldResetter;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV3Generator;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV4Generator;
use App\Core\Application\Support\Scaffolding\ScaffoldRoutePermissionCleaner;
use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

final class ModuleCrudScaffoldResetterTest extends TestCase
{
    public function test_it_resets_generated_scaffold_and_cleans_target_wiring(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-resetter-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedMasterProvinsiModel($filesystem, $basePath);

        $schemaInspector = new ResetFakeMasterSchemaInspector();
        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: $schemaInspector,
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $generator->generate(new CrudScaffoldV3Options(
            module: 'Master',
            tables: ['public.m_kota'],
            mode: 'create-new',
            route: 'wilayah/provinsi/kota',
            folder: 'Wilayah',
            parent: 'm_provinsi',
            force: true,
        ));

        $cleaner = new FakeScaffoldRoutePermissionCleaner();
        $resetter = new ModuleCrudScaffoldResetter(
            inspector: $schemaInspector,
            files: $filesystem,
            routePermissionCleaner: $cleaner,
            basePath: $basePath,
        );

        $result = $resetter->reset(new CrudScaffoldResetOptions(
            module: 'Master',
            table: 'public.m_kota',
            route: 'wilayah/provinsi/kota',
            folder: 'Wilayah',
            parent: 'm_provinsi',
        ));

        self::assertFileDoesNotExist($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Wilayah/MKota.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Master/Presentation/Http/Controllers/Wilayah/KotaController.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Master/Presentation/Routes/Wilayah/Kota.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Master/Infrastructure/Repositories/Wilayah/EloquentMKotaRepository.php');

        $apiContents = $filesystem->get($basePath.'/app/Modules/Master/Presentation/Routes/api.php');
        self::assertStringNotContainsString("require __DIR__.'/Wilayah/Kota.php';", $apiContents);

        $providerContents = $filesystem->get($basePath.'/app/Modules/Master/Infrastructure/MasterServiceProvider.php');
        self::assertStringNotContainsString('MKotaRepositoryInterface', $providerContents);
        self::assertStringNotContainsString('EloquentMKotaRepository', $providerContents);
        self::assertStringNotContainsString('MKotaPolicy', $providerContents);
        self::assertStringNotContainsString('MKota::class => MKotaPolicy::class,', $providerContents);

        self::assertSame(['master.wilayah.provinsi.kota'], $cleaner->cleanedPrefixes);
        self::assertNotEmpty($result->deleted);
        self::assertNotEmpty($result->updated);
    }

    public function test_it_supports_dry_run_and_rerun_without_errors(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-resetter-dry-run-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedMasterProvinsiModel($filesystem, $basePath);

        $schemaInspector = new ResetFakeMasterSchemaInspector();
        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: $schemaInspector,
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $generator->generate(new CrudScaffoldV3Options(
            module: 'Master',
            tables: ['public.m_kota'],
            mode: 'create-new',
            route: 'wilayah/provinsi/kota',
            folder: 'Wilayah',
            parent: 'm_provinsi',
            force: true,
        ));

        $cleaner = new FakeScaffoldRoutePermissionCleaner();
        $resetter = new ModuleCrudScaffoldResetter(
            inspector: $schemaInspector,
            files: $filesystem,
            routePermissionCleaner: $cleaner,
            basePath: $basePath,
        );

        $dryRun = $resetter->reset(new CrudScaffoldResetOptions(
            module: 'Master',
            table: 'public.m_kota',
            route: 'wilayah/provinsi/kota',
            folder: 'Wilayah',
            parent: 'm_provinsi',
            dryRun: true,
        ));

        self::assertFileExists($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Wilayah/MKota.php');
        self::assertNotEmpty($dryRun->planned);
        self::assertSame(['master.wilayah.provinsi.kota'], $cleaner->cleanedPrefixes);

        $resetter->reset(new CrudScaffoldResetOptions(
            module: 'Master',
            table: 'public.m_kota',
            route: 'wilayah/provinsi/kota',
            folder: 'Wilayah',
            parent: 'm_provinsi',
        ));

        $rerun = $resetter->reset(new CrudScaffoldResetOptions(
            module: 'Master',
            table: 'public.m_kota',
            route: 'wilayah/provinsi/kota',
            folder: 'Wilayah',
            parent: 'm_provinsi',
        ));

        self::assertNotEmpty($rerun->skipped);
    }

    public function test_it_resets_hr_scaffold_without_needing_related_model_namespace_resolution(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-resetter-hr-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedHrBiodataScaffoldArtifacts($filesystem, $basePath);

        $cleaner = new FakeScaffoldRoutePermissionCleaner();
        $resetter = new ModuleCrudScaffoldResetter(
            inspector: new ResetHrSchemaInspector(),
            files: $filesystem,
            routePermissionCleaner: $cleaner,
            basePath: $basePath,
        );

        $result = $resetter->reset(new CrudScaffoldResetOptions(
            module: 'HR',
            table: 'public.hr_biodata',
            route: 'profile/biodata',
            folder: 'Profile',
        ));

        self::assertFileDoesNotExist($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/Biodata.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/HR/Presentation/Http/Controllers/Profile/BiodataController.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/HR/Presentation/Routes/Profile/Biodata.php');
        self::assertStringNotContainsString("require __DIR__.'/Profile/Biodata.php';", $filesystem->get($basePath.'/app/Modules/HR/Presentation/Routes/api.php'));
        self::assertSame(['hr.profile.biodata'], $cleaner->cleanedPrefixes);
        self::assertNotEmpty($result->deleted);
    }

    public function test_it_resets_root_default_v4_scaffold_without_folder_option(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-resetter-root-v4-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $schemaInspector = new ResetAcademicRootSchemaInspector();
        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: $schemaInspector,
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $generator->generate(new CrudScaffoldV3Options(
            module: 'Academic',
            tables: ['public.academic_students'],
            mode: 'create-new',
            route: 'students',
            force: true,
        ));

        $cleaner = new FakeScaffoldRoutePermissionCleaner();
        $resetter = new ModuleCrudScaffoldResetter(
            inspector: $schemaInspector,
            files: $filesystem,
            routePermissionCleaner: $cleaner,
            basePath: $basePath,
        );

        $result = $resetter->reset(new CrudScaffoldResetOptions(
            module: 'Academic',
            table: 'public.academic_students',
            route: 'students',
        ));

        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Infrastructure/Eloquent/AcademicStudents.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Queries/GetAcademicStudentsDetailQuery.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Actions/CreateAcademicStudentsAction.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Services/AcademicStudentsMutationService.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Domain/Contracts/AcademicStudentsRepositoryInterface.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Domain/Policies/AcademicStudentsPolicy.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Presentation/Http/Controllers/StudentsController.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Presentation/Http/Resources/AcademicStudentsResource.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Presentation/Routes/Students.php');
        self::assertStringNotContainsString("require __DIR__.'/Students.php';", $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Routes/api.php'));
        self::assertSame(['academic.students'], $cleaner->cleanedPrefixes);
        self::assertNotEmpty($result->deleted);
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

final class FakeScaffoldRoutePermissionCleaner extends ScaffoldRoutePermissionCleaner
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

final class ResetFakeMasterSchemaInspector implements SchemaInspectorInterface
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

final class ResetAcademicRootSchemaInspector implements SchemaInspectorInterface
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
            default => throw new RuntimeException('Unknown table ['.$table.']'),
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

final class ResetHrSchemaInspector implements SchemaInspectorInterface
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
