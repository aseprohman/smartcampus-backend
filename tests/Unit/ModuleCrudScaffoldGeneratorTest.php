<?php

namespace Tests\Unit;

use App\Core\Application\Support\Scaffolding\CrudScaffoldOptions;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldGenerator;
use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

final class ModuleCrudScaffoldGeneratorTest extends TestCase
{
    public function test_it_generates_new_module_crud_scaffold_from_schema_metadata(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldGenerator(
            inspector: new FakeSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $result = $generator->generate(new CrudScaffoldOptions(
            module: 'Academic',
            tables: ['public.academic_departments'],
            validationEnabled: true,
        ));

        self::assertNotEmpty($result->written);
        self::assertFileExists($basePath.'/app/Modules/Academic/Infrastructure/Eloquent/Department.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Presentation/Http/Requests/StoreDepartmentRequest.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Presentation/Routes/department.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Presentation/Routes/web.php');
        self::assertDirectoryExists($basePath.'/app/Modules/Academic/Application/Events');
        self::assertDirectoryExists($basePath.'/app/Modules/Academic/Application/Jobs');
        self::assertDirectoryExists($basePath.'/app/Modules/Academic/Application/Listeners');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Events/DepartmentCreated.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Jobs/ProcessDepartmentBulkUpsertJob.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Listeners/RecordDepartmentAuditTrail.php');

        $modelContents = $filesystem->get($basePath.'/app/Modules/Academic/Infrastructure/Eloquent/Department.php');
        self::assertStringContainsString('belongsTo(Faculty::class', $modelContents);
        self::assertStringContainsString('hasMany(Student::class', $modelContents);

        $requestContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Http/Requests/StoreDepartmentRequest.php');
        self::assertStringContainsString("Rule::unique('academic_departments', 'code')->whereNull('deleted_at')", $requestContents);
        self::assertStringContainsString("Rule::exists('academic_faculties', 'id')->whereNull('deleted_at')", $requestContents);
        self::assertStringContainsString("'id' => ['prohibited']", $requestContents);
        self::assertStringContainsString("'created_at' => ['prohibited']", $requestContents);
        self::assertStringContainsString("'updated_at' => ['prohibited']", $requestContents);
        self::assertStringContainsString("'deleted_at' => ['prohibited']", $requestContents);
        self::assertStringNotContainsString("'created_by' => ['prohibited']", $requestContents);
        self::assertStringNotContainsString("'updated_by' => ['prohibited']", $requestContents);
        self::assertStringNotContainsString("'deleted_by' => ['prohibited']", $requestContents);
        self::assertStringNotContainsString("'is_system' => ['prohibited']", $requestContents);

        $routeContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Routes/department.php');
        self::assertStringContainsString("Route::post('bulk', 'bulkUpsert')", $routeContents);
        self::assertStringContainsString("permission:academic.department.bulk", $routeContents);
        self::assertStringContainsString("Route::prefix('department')", $routeContents);
        self::assertStringContainsString("->name('department.')", $routeContents);

        $apiContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Routes/api.php');
        self::assertStringContainsString("require __DIR__.'/department.php';", $apiContents);
        self::assertStringNotContainsString("loadRoutesFrom(__DIR__.'/../../Presentation/Routes/web.php');", $filesystem->get($basePath.'/app/Modules/Academic/Infrastructure/Providers/AcademicServiceProvider.php'));

        $providerContents = $filesystem->get($bootstrapPath);
        self::assertStringContainsString('App\\Modules\\Academic\\Infrastructure\\Providers\\AcademicServiceProvider::class,', $providerContents);

        $serviceContents = $filesystem->get($basePath.'/app/Modules/Academic/Application/Services/DepartmentMutationService.php');
        self::assertStringNotContainsString('newModel()', $serviceContents);
        self::assertStringContainsString('private const MODEL_CLASS = Department::class;', $serviceContents);
        self::assertStringContainsString('public function makeFilled(array $attributes): Department', $serviceContents);

        $createActionContents = $filesystem->get($basePath.'/app/Modules/Academic/Application/Actions/CreateDepartmentAction.php');
        self::assertStringContainsString("\$model = \$this->service->makeFilled(\$data->attributes);", $createActionContents);

        $bulkActionContents = $filesystem->get($basePath.'/app/Modules/Academic/Application/Actions/BulkUpsertDepartmentAction.php');
        self::assertStringContainsString("\$model = \$this->service->makeFilled(\$item->attributes);", $bulkActionContents);
        self::assertStringNotContainsString("\$this->service->newModel()", $bulkActionContents);

        $migrationFiles = glob($basePath.'/app/Modules/Academic/Infrastructure/Database/Migrations/*_create_academic_departments_table.php');
        self::assertIsArray($migrationFiles);
        self::assertCount(1, $migrationFiles);
        $migrationContents = $filesystem->get($migrationFiles[0]);
        self::assertStringContainsString("Schema::create('academic_departments'", $migrationContents);
        self::assertStringContainsString("\$table->increments('id');", $migrationContents);
        self::assertStringContainsString("\$table->string('code', 96);", $migrationContents);
        self::assertStringContainsString("\$table->integer('id_academic_faculties')->nullable();", $migrationContents);
        self::assertStringContainsString("\$table->json('metadata')->nullable();", $migrationContents);
        self::assertStringContainsString("\$table->unique('code', 'academic_departments_code_unique');", $migrationContents);
        self::assertStringContainsString("\$table->foreign('id_academic_faculties', 'academic_departments_id_academic_faculties_foreign')->references('id')->on('academic_faculties')->nullOnDelete();", $migrationContents);
    }

    public function test_it_can_generate_scaffold_without_bulk_artifacts(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-no-bulk-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldGenerator(
            inspector: new FakeSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $generator->generate(new CrudScaffoldOptions(
            module: 'Academic',
            tables: ['public.academic_departments'],
            validationEnabled: true,
            bulkEnabled: false,
        ));

        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/DTO/BulkUpsertDepartmentItemData.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Actions/BulkUpsertDepartmentAction.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Presentation/Http/Requests/BulkUpsertDepartmentRequest.php');

        $routeContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Routes/department.php');
        self::assertStringNotContainsString("Route::post('bulk', 'bulkUpsert')", $routeContents);
        self::assertStringNotContainsString("permission:academic.department.bulk", $routeContents);

        $controllerContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Http/Controllers/DepartmentController.php');
        self::assertStringNotContainsString('public function bulkUpsert(', $controllerContents);
        self::assertStringNotContainsString('BulkUpsertDepartmentAction', $controllerContents);
        self::assertStringNotContainsString('BulkUpsertDepartmentRequest', $controllerContents);
    }
}

final class FakeSchemaInspector implements SchemaInspectorInterface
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
                    ['name' => 'id_academic_faculties', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'metadata', 'type_name' => 'jsonb', 'type' => 'jsonb', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'status', 'type_name' => 'varchar', 'type' => 'character varying(32)', 'nullable' => false, 'default' => "'active'::character varying", 'auto_increment' => false],
                    ['name' => 'created_at', 'type_name' => 'timestamptz', 'type' => 'timestamp(0) with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'updated_at', 'type_name' => 'timestamptz', 'type' => 'timestamp(0) with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'deleted_at', 'type_name' => 'timestamptz', 'type' => 'timestamp(0) with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'academic_departments_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                    ['name' => 'academic_departments_code_unique', 'columns' => ['code'], 'type' => 'btree', 'unique' => true, 'primary' => false],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'academic_departments_id_academic_faculties_foreign',
                        'columns' => ['id_academic_faculties'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'academic_faculties',
                        'foreign_columns' => ['id'],
                        'on_update' => 'no action',
                        'on_delete' => 'set null',
                    ],
                ],
            ],
            'academic_faculties' => [
                'table' => 'academic_faculties',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'name', 'type_name' => 'varchar', 'type' => 'character varying(150)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'deleted_at', 'type_name' => 'timestamptz', 'type' => 'timestamp(0) with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'academic_faculties_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
            'academic_students' => [
                'table' => 'academic_students',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'id_academic_departments', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'academic_students_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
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
        return ['public.academic_departments', 'public.academic_faculties', 'public.academic_students'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return array_key_exists($this->normalizeTable($table), $this->schemas());
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        $schema = $this->inspectTable($table, $connection);

        foreach ($schema['columns'] as $item) {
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
