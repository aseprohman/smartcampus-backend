<?php

namespace Tests\Unit;

use App\Core\Application\Support\Scaffolding\CrudScaffoldV2Options;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV2Generator;
use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

final class ModuleCrudScaffoldV2GeneratorTest extends TestCase
{
    public function test_it_generates_subresource_scaffold_from_parent_child_schema(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v2-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV2Generator(
            inspector: new FakeSchemaInspectorV2(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $generator->generate(new CrudScaffoldV2Options(
            module: 'Academic',
            tables: ['public.academic_students'],
            validationEnabled: true,
            subresourceEnabled: true,
        ));

        $routePath = $basePath.'/app/Modules/Academic/Presentation/Routes/department-student.php';
        self::assertFileExists($routePath);

        $routeContents = $filesystem->get($routePath);
        self::assertStringContainsString("Route::prefix('department/{departmentId}/student')", $routeContents);
        self::assertStringContainsString("->name('department.student.')", $routeContents);
        self::assertStringContainsString("->whereNumber('departmentId')", $routeContents);
        self::assertStringContainsString("->whereNumber('studentId')", $routeContents);

        $controllerContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Http/Controllers/StudentController.php');
        self::assertStringContainsString('string $departmentId', $controllerContents);
        self::assertStringContainsString("'id_academic_departments' => \$departmentId", $controllerContents);

        $indexQueryContents = $filesystem->get($basePath.'/app/Modules/Academic/Application/Queries/GetStudentListQuery.php');
        self::assertStringContainsString('execute(IndexStudentData $criteria, array $scopedFilters = [])', $indexQueryContents);
        self::assertStringContainsString("\$filters[(string) \$key] = \$value;", $indexQueryContents);

        $detailQueryContents = $filesystem->get($basePath.'/app/Modules/Academic/Application/Queries/GetStudentDetailQuery.php');
        self::assertStringContainsString("->where('id', trim(\$id));", $detailQueryContents);
        self::assertStringContainsString("->where((string) \$column, \$value);", $detailQueryContents);

        $createActionContents = $filesystem->get($basePath.'/app/Modules/Academic/Application/Actions/CreateStudentAction.php');
        self::assertStringContainsString('execute(CreateStudentData $data, ?string $actorId = null, array $forcedAttributes = [])', $createActionContents);
        self::assertStringContainsString("\$this->service->makeFilled(array_merge(\$data->attributes, \$forcedAttributes));", $createActionContents);

        $updateActionContents = $filesystem->get($basePath.'/app/Modules/Academic/Application/Actions/UpdateStudentAction.php');
        self::assertStringContainsString('array $constraints = [],', $updateActionContents);
        self::assertStringContainsString('array $forcedAttributes = [],', $updateActionContents);

        $bulkActionContents = $filesystem->get($basePath.'/app/Modules/Academic/Application/Actions/BulkUpsertStudentAction.php');
        self::assertStringContainsString('array $sharedAttributes = [],', $bulkActionContents);
        self::assertStringContainsString('array $constraints = [],', $bulkActionContents);

        $storeRequestContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Http/Requests/StoreStudentRequest.php');
        self::assertStringNotContainsString("'id_academic_departments' =>", $storeRequestContents);

        $modelContents = $filesystem->get($basePath.'/app/Modules/Academic/Infrastructure/Eloquent/Student.php');
        self::assertStringContainsString('protected $fillable = [', $modelContents);
        self::assertStringContainsString("'student_number'", $modelContents);
        self::assertStringContainsString("'name'", $modelContents);
        self::assertStringContainsString("'id_academic_departments'", $modelContents);
        self::assertStringNotContainsString('protected $guarded = [];', $modelContents);
        preg_match('/protected \$fillable = \[(.*?)\];/s', $modelContents, $fillableMatches);
        $fillableBlock = $fillableMatches[1] ?? '';
        self::assertStringNotContainsString("'id'", $fillableBlock);
        self::assertStringNotContainsString("'created_at'", $fillableBlock);
        self::assertStringNotContainsString("'updated_at'", $fillableBlock);
        self::assertStringNotContainsString("'deleted_at'", $fillableBlock);

        $serviceContents = $filesystem->get($basePath.'/app/Modules/Academic/Application/Services/StudentMutationService.php');
        self::assertStringContainsString('private const FILLABLE_FIELDS = [', $serviceContents);
        self::assertStringContainsString('foreach (self::FILLABLE_FIELDS as $field)', $serviceContents);
        self::assertStringContainsString('if (! array_key_exists($field, $attributes)) {', $serviceContents);
        self::assertStringContainsString('$model->{$field} = $this->normalizeAttribute($field, $attributes[$field]);', $serviceContents);
    }
}

final class FakeSchemaInspectorV2 implements SchemaInspectorInterface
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
