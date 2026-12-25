<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV3Generator;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

final class GenerateModuleCrudScaffoldV3CommandTest extends TestCase
{
    public function test_command_generates_v3_scaffold_with_folder_override_for_all_layers(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v3-command-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, <<<'PHP'
<?php

return [
    App\Core\Infrastructure\Providers\CoreServiceProvider::class,
    App\Providers\AppServiceProvider::class
];
PHP);
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new ConsoleFakeSchemaInspectorV3(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV3Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv3', [
            'module' => 'Academic',
            '--table' => ['public.academic_students'],
            '--route' => 'wilayah/provinsi/kota',
            '--parent' => 'id_academic_departments',
            '--folder' => 'Wilayah',
            '--bulk' => '1',
            '--action' => 'index,show,store,update,destroy',
            '--status' => 'draft,approved',
            '--force' => true,
        ])
            ->expectsOutputToContain('Scaffold v3 generation completed.')
            ->assertExitCode(0);

        $routePath = $basePath.'/app/Modules/Academic/Presentation/Routes/Wilayah/Kota.php';
        self::assertFileExists($routePath);

        $routeContents = $filesystem->get($routePath);
        self::assertStringContainsString("Route::prefix('wilayah/provinsi/{departmentId}/kota')", $routeContents);
        self::assertStringContainsString("Route::post('bulk', 'bulkUpsert')", $routeContents);
        self::assertStringContainsString("Route::post('{studentId}/draft', 'draft')", $routeContents);
        self::assertStringContainsString("Route::post('{studentId}/approved', 'approved')", $routeContents);

        $apiContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Routes/api.php');
        self::assertStringContainsString("require __DIR__.'/Wilayah/Kota.php';", $apiContents);

        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Actions/Wilayah/BulkUpsertAcademicStudentsAction.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Actions/Wilayah/UpdateAcademicStudentsStatusAction.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Presentation/Http/Controllers/Wilayah/KotaController.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Application/DTO/Wilayah/CreateStudentData.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Services/Wilayah/AcademicStudentsMutationService.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Domain/Policies/Wilayah/AcademicStudentsPolicy.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Infrastructure/Eloquent/Wilayah/AcademicStudents.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Infrastructure/Repositories/Wilayah/EloquentAcademicStudentsRepository.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Infrastructure/AcademicServiceProvider.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Infrastructure/Providers');
        $controllerContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Http/Controllers/Wilayah/KotaController.php');
        self::assertStringContainsString('namespace App\\Modules\\Academic\\Presentation\\Http\\Controllers\\Wilayah;', $controllerContents);
        self::assertStringContainsString('use App\\Modules\\Academic\\Infrastructure\\Eloquent\\Wilayah\\AcademicStudents;', $controllerContents);
        self::assertStringContainsString('use App\\Modules\\Academic\\Application\\Queries\\Wilayah\\GetAcademicStudentsDetailQuery;', $controllerContents);
        self::assertStringContainsString('use App\\Modules\\Academic\\Application\\Queries\\Wilayah\\GetAcademicStudentsListQuery;', $controllerContents);
        self::assertStringContainsString('public function bulkUpsert(', $controllerContents);
        self::assertStringContainsString('public function draft(', $controllerContents);
        self::assertStringContainsString('public function approved(', $controllerContents);

        $providerContents = $filesystem->get($basePath.'/app/Modules/Academic/Infrastructure/AcademicServiceProvider.php');
        self::assertStringContainsString('namespace App\\Modules\\Academic\\Infrastructure;', $providerContents);
        self::assertStringContainsString("\$this->loadMigrationsFrom(__DIR__.'/Database/Migrations');", $providerContents);
        self::assertStringContainsString("\$this->loadRoutesFrom(__DIR__.'/../Presentation/Routes/api.php');", $providerContents);
        self::assertStringContainsString('AcademicStudentsRepositoryInterface', $providerContents);
        self::assertStringContainsString('EloquentAcademicStudentsRepository', $providerContents);
        self::assertStringContainsString('AcademicStudentsPolicy', $providerContents);

        $this->artisan('core:module:scaffoldv3', [
            'module' => 'Academic',
            '--table' => ['public.academic_students'],
            '--route' => 'wilayah/provinsi/kota',
            '--parent' => 'id_academic_departments',
            '--folder' => 'Wilayah',
            '--bulk' => '1',
            '--action' => 'index,show,store,update,destroy',
            '--status' => 'draft,approved',
            '--force' => true,
        ])
            ->expectsOutputToContain('Scaffold v3 generation completed.')
            ->assertExitCode(0);

        $bootstrapContents = $filesystem->get($bootstrapPath);
        self::assertStringContainsString("App\\Providers\\AppServiceProvider::class,\n    App\\Modules\\Academic\\Infrastructure\\AcademicServiceProvider::class,", $bootstrapContents);
        self::assertSame(1, substr_count($bootstrapContents, 'App\\Modules\\Academic\\Infrastructure\\AcademicServiceProvider::class'));
    }

    public function test_command_generates_m_kota_as_mkota_not_mkotum(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v3-master-kota-command-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedMasterProvinsiModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new ConsoleFakeMasterSchemaInspectorV3(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV3Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv3', [
            'module' => 'Master',
            '--table' => ['public.m_kota'],
            '--route' => 'wilayah/provinsi/kota',
            '--parent' => 'm_provinsi',
            '--folder' => 'Wilayah',
            '--bulk' => '1',
            '--action' => 'index,show,store,update,destroy',
            '--force' => true,
        ])
            ->expectsOutputToContain('Scaffold v3 generation completed.')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Wilayah/MKota.php');
        self::assertFileExists($basePath.'/app/Modules/Master/Presentation/Http/Controllers/Wilayah/KotaController.php');
        self::assertFileExists($basePath.'/app/Modules/Master/Domain/Policies/Wilayah/MKotaPolicy.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Wilayah/MKotum.php');

        $routeContents = $filesystem->get($basePath.'/app/Modules/Master/Presentation/Routes/Wilayah/Kota.php');
        self::assertStringContainsString('use App\\Modules\\Master\\Presentation\\Http\\Controllers\\Wilayah\\KotaController;', $routeContents);
        self::assertStringContainsString("Route::get('{mKotaId}', 'show')", $routeContents);
        self::assertStringNotContainsString('mKotumId', $routeContents);
    }

    public function test_command_generates_only_index_dependencies_when_action_is_index(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v3-command-index-only-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new ConsoleFakeSchemaInspectorV3(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV3Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv3', [
            'module' => 'Academic',
            '--table' => ['public.academic_students'],
            '--route' => 'students',
            '--folder' => 'Students',
            '--action' => 'index',
            '--bulk' => '1',
        ])
            ->expectsOutputToContain('Scaffold v3 generation completed.')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Queries/Students/GetAcademicStudentsListQuery.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Queries/Students/GetAcademicStudentsDetailQuery.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Actions/Students/BulkUpsertAcademicStudentsAction.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Services/Students/AcademicStudentsMutationService.php');

        $controllerContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Http/Controllers/Students/StudentsController.php');
        self::assertStringContainsString('public function index(', $controllerContents);
        self::assertStringNotContainsString('public function bulkUpsert(', $controllerContents);
        self::assertStringNotContainsString('public function show(', $controllerContents);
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
}

final class ConsoleFakeSchemaInspectorV3 implements \App\Core\Application\Support\Scaffolding\SchemaInspectorInterface
{
    /**
     * @return array<string, array{table:string,columns:array<int, array<string, mixed>>,indexes:array<int, array<string, mixed>>,foreign_keys:array<int, array<string, mixed>>}>
     */
    private function schemas(): array
    {
        return [
            'academic_departments' => [
                'table' => 'academic_departments',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'code', 'type_name' => 'varchar', 'type' => 'character varying(96)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'name', 'type_name' => 'varchar', 'type' => 'character varying(150)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'deleted_at', 'type_name' => 'timestamptz', 'type' => 'timestamp(0) with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'academic_departments_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                    ['name' => 'academic_departments_code_unique', 'columns' => ['code'], 'type' => 'btree', 'unique' => true, 'primary' => false],
                ],
                'foreign_keys' => [],
            ],
            'academic_students' => [
                'table' => 'academic_students',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'student_number', 'type_name' => 'varchar', 'type' => 'character varying(32)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'name', 'type_name' => 'varchar', 'type' => 'character varying(150)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'status', 'type_name' => 'varchar', 'type' => 'character varying(32)', 'nullable' => false, 'default' => "'draft'::character varying", 'auto_increment' => false],
                    ['name' => 'id_academic_departments', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'created_at', 'type_name' => 'timestamptz', 'type' => 'timestamp(0) with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'updated_at', 'type_name' => 'timestamptz', 'type' => 'timestamp(0) with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'deleted_at', 'type_name' => 'timestamptz', 'type' => 'timestamp(0) with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'academic_students_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                    ['name' => 'academic_students_student_number_unique', 'columns' => ['student_number'], 'type' => 'btree', 'unique' => true, 'primary' => false],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'academic_students_id_academic_departments_foreign',
                        'columns' => ['id_academic_departments'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'academic_departments',
                        'foreign_columns' => ['id'],
                        'on_update' => 'no action',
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
        return ['public.academic_departments', 'public.academic_students'];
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

final class ConsoleFakeMasterSchemaInspectorV3 implements \App\Core\Application\Support\Scaffolding\SchemaInspectorInterface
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
