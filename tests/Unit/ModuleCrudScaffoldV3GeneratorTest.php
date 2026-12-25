<?php

namespace Tests\Unit;

use App\Core\Application\Support\Scaffolding\CrudScaffoldV3Options;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV3Generator;
use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

final class ModuleCrudScaffoldV3GeneratorTest extends TestCase
{
    public function test_it_generates_nested_parent_route_hierarchy_for_subresource_scaffold(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v3-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new FakeSchemaInspectorV3(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $generator->generate(new CrudScaffoldV3Options(
            module: 'Academic',
            tables: ['public.academic_students'],
            route: 'wilayah/provinsi/kota',
            bulkEnabled: false,
            parent: 'id_academic_departments',
            actions: ['index', 'show', 'store'],
            statuses: ['draft', 'approved'],
        ));

        $routePath = $basePath.'/app/Modules/Academic/Presentation/Routes/Wilayah/Provinsi/Kota.php';
        self::assertFileExists($routePath);

        $routeContents = $filesystem->get($routePath);
        self::assertStringContainsString("Route::prefix('wilayah/provinsi/{departmentId}/kota')", $routeContents);
        self::assertStringContainsString("->name('wilayah.provinsi.kota.')", $routeContents);
        self::assertStringContainsString("->whereNumber('departmentId')", $routeContents);
        self::assertStringContainsString("->whereNumber('studentId')", $routeContents);
        self::assertStringNotContainsString("Route::post('bulk', 'bulkUpsert')", $routeContents);
        self::assertStringNotContainsString("Route::put('{studentId}', 'update')", $routeContents);
        self::assertStringNotContainsString("Route::delete('{studentId}', 'destroy')", $routeContents);
        self::assertStringContainsString("Route::post('{studentId}/draft', 'draft')", $routeContents);
        self::assertStringContainsString("Route::post('{studentId}/approved', 'approved')", $routeContents);
        self::assertStringContainsString("permission:academic.wilayah.provinsi.kota.index", $routeContents);
        self::assertStringContainsString("permission:academic.wilayah.provinsi.kota.draft", $routeContents);

        $apiContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Routes/api.php');
        self::assertStringContainsString("require __DIR__.'/Wilayah/Provinsi/Kota.php';", $apiContents);

        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Actions/Wilayah/Provinsi/Kota/UpdateAcademicStudentsStatusAction.php');
        $statusActionContents = $filesystem->get($basePath.'/app/Modules/Academic/Application/Actions/Wilayah/Provinsi/Kota/UpdateAcademicStudentsStatusAction.php');
        self::assertStringContainsString('private const ALLOWED_STATUSES = [', $statusActionContents);
        self::assertStringContainsString("'draft'", $statusActionContents);
        self::assertStringContainsString("'approved'", $statusActionContents);
        self::assertStringContainsString("throw new InvalidArgumentException(sprintf('Status [%s] tidak didukung untuk Student.', \$status));", $statusActionContents);
        self::assertStringContainsString('namespace App\\Modules\\Academic\\Application\\Actions\\Wilayah\\Provinsi\\Kota;', $statusActionContents);

        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Actions/Wilayah/Provinsi/Kota/CreateAcademicStudentsAction.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Queries/Wilayah/Provinsi/Kota/GetAcademicStudentsListQuery.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Queries/Wilayah/Provinsi/Kota/GetAcademicStudentsDetailQuery.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Presentation/Http/Requests/Wilayah/Provinsi/Kota/StoreStudentRequest.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Presentation/Http/Controllers/Wilayah/Provinsi/Kota/KotaController.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Domain/Policies/Wilayah/Provinsi/Kota/AcademicStudentsPolicy.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Domain/Contracts/Wilayah/Provinsi/Kota/AcademicStudentsRepositoryInterface.php');

        $controllerContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Http/Controllers/Wilayah/Provinsi/Kota/KotaController.php');
        self::assertStringContainsString('namespace App\\Modules\\Academic\\Presentation\\Http\\Controllers\\Wilayah\\Provinsi\\Kota;', $controllerContents);
        self::assertStringContainsString('public function index(', $controllerContents);
        self::assertStringContainsString('public function show(', $controllerContents);
        self::assertStringContainsString('public function store(', $controllerContents);
        self::assertStringContainsString('public function draft(', $controllerContents);
        self::assertStringContainsString('public function approved(', $controllerContents);
        self::assertStringNotContainsString('public function update(', $controllerContents);
        self::assertStringNotContainsString('public function destroy(', $controllerContents);
        self::assertStringNotContainsString('public function bulkUpsert(', $controllerContents);

        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Actions/Wilayah/Provinsi/Kota/BulkUpsertAcademicStudentsAction.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Presentation/Http/Requests/Wilayah/Provinsi/Kota/BulkUpsertStudentRequest.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Actions/Wilayah/Provinsi/Kota/UpdateAcademicStudentsAction.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Actions/Wilayah/Provinsi/Kota/DeleteAcademicStudentsAction.php');
    }

    public function test_it_fails_fast_for_incremental_modules_that_still_use_legacy_provider_contract(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v3-legacy-provider-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';
        $legacyProviderPath = $basePath.'/app/Modules/Master/Infrastructure/Providers/MasterServiceProvider.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->ensureDirectoryExists(dirname($legacyProviderPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $filesystem->put($legacyProviderPath, "<?php\n\nnamespace App\\Modules\\Master\\Infrastructure\\Providers;\n\nfinal class MasterServiceProvider {}\n");

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new FakeSchemaInspectorV3(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Provider modul [Master] masih memakai kontrak legacy');

        $generator->generate(new CrudScaffoldV3Options(
            module: 'Master',
            tables: ['public.academic_students'],
            mode: 'incremental',
            route: 'wilayah/provinsi/kota',
        ));
    }

    public function test_it_normalizes_bootstrap_providers_without_trailing_comma_and_avoids_duplicates(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v3-bootstrap-normalize-'.bin2hex(random_bytes(6));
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
            inspector: new FakeSchemaInspectorV3(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $options = new CrudScaffoldV3Options(
            module: 'Academic',
            tables: ['public.academic_students'],
            mode: 'create-new',
            route: 'wilayah/provinsi/kota',
        );

        $generator->generate($options);
        $generator->generate(new CrudScaffoldV3Options(
            module: 'Academic',
            tables: ['public.academic_students'],
            mode: 'create-new',
            route: 'wilayah/provinsi/kota',
            force: true,
        ));

        $contents = $filesystem->get($bootstrapPath);
        self::assertSame(1, substr_count($contents, 'App\\Modules\\Academic\\Infrastructure\\AcademicServiceProvider::class'));
        self::assertStringContainsString("App\\Providers\\AppServiceProvider::class,\n    App\\Modules\\Academic\\Infrastructure\\AcademicServiceProvider::class,", $contents);
        self::assertStringContainsString("return [\n", $contents);
        self::assertStringEndsWith("];\n", $contents);
    }

    public function test_it_repairs_lightly_corrupted_bootstrap_provider_entries(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v3-bootstrap-repair-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, <<<'PHP'
<?php

return [
    App\Core\Infrastructure\Providers\CoreServiceProvider::class,
    App\Providers\HorizonServiceProvider::class
    App\Modules\Master\Infrastructure\MasterServiceProvider::class,
];
PHP);
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new FakeSchemaInspectorV3(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $generator->generate(new CrudScaffoldV3Options(
            module: 'Master',
            tables: ['public.academic_students'],
            mode: 'create-new',
            route: 'wilayah/provinsi/kota',
            force: true,
        ));

        $contents = $filesystem->get($bootstrapPath);
        self::assertStringContainsString("App\\Providers\\HorizonServiceProvider::class,\n    App\\Modules\\Master\\Infrastructure\\MasterServiceProvider::class,", $contents);
        self::assertSame(1, substr_count($contents, 'App\\Modules\\Master\\Infrastructure\\MasterServiceProvider::class'));
    }

    public function test_it_fails_for_bootstrap_provider_files_that_are_not_return_arrays(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v3-bootstrap-invalid-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\n\$providers = [];\n");
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new FakeSchemaInspectorV3(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Bootstrap providers file tidak valid');

        $generator->generate(new CrudScaffoldV3Options(
            module: 'Academic',
            tables: ['public.academic_students'],
            mode: 'create-new',
            route: 'wilayah/provinsi/kota',
        ));
    }

    public function test_it_keeps_indonesian_singular_words_stable_for_m_kota(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v3-m-kota-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedMasterProvinsiModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new FakeMasterSchemaInspectorV3(),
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

        self::assertFileExists($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Wilayah/MKota.php');
        self::assertFileExists($basePath.'/app/Modules/Master/Presentation/Http/Controllers/Wilayah/KotaController.php');
        self::assertFileExists($basePath.'/app/Modules/Master/Application/DTO/Wilayah/CreateMKotaData.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Wilayah/MKotum.php');

        $routeContents = $filesystem->get($basePath.'/app/Modules/Master/Presentation/Routes/Wilayah/Kota.php');
        self::assertStringContainsString('use App\\Modules\\Master\\Presentation\\Http\\Controllers\\Wilayah\\KotaController;', $routeContents);
        self::assertStringContainsString("Route::get('{mKotaId}', 'show')", $routeContents);
        self::assertStringContainsString("->whereNumber('mKotaId')", $routeContents);
        self::assertStringNotContainsString('mKotumId', $routeContents);
    }

    public function test_it_accepts_bootstrap_providers_file_that_returns_variable_provider_array(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v3-bootstrap-variable-return-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, <<<'PHP'
<?php

$providers = [
    App\Core\Infrastructure\Providers\CoreServiceProvider::class,
    App\Providers\AppServiceProvider::class,
];

return $providers;
PHP);
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new FakeSchemaInspectorV3(),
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

        $providers = $filesystem->get($bootstrapPath);
        self::assertStringContainsString('App\\Modules\\Academic\\Infrastructure\\AcademicServiceProvider::class,', $providers);
        self::assertStringContainsString('App\\Core\\Infrastructure\\Providers\\CoreServiceProvider::class,', $providers);
        self::assertStringContainsString('App\\Providers\\AppServiceProvider::class,', $providers);
    }

    public function test_it_generates_only_index_artifacts_when_action_is_index(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v3-index-only-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new FakeSchemaInspectorV3(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $generator->generate(new CrudScaffoldV3Options(
            module: 'Academic',
            tables: ['public.academic_students'],
            route: 'students',
            actions: ['index'],
            bulkEnabled: true,
        ));

        $controllerContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Http/Controllers/Students/StudentsController.php');
        self::assertStringContainsString('public function index(', $controllerContents);
        self::assertStringNotContainsString('public function show(', $controllerContents);
        self::assertStringNotContainsString('public function store(', $controllerContents);
        self::assertStringNotContainsString('public function update(', $controllerContents);
        self::assertStringNotContainsString('public function destroy(', $controllerContents);
        self::assertStringNotContainsString('public function bulkUpsert(', $controllerContents);

        $routeContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Routes/Students.php');
        self::assertStringContainsString("Route::get('/', 'index')", $routeContents);
        self::assertStringNotContainsString("Route::get('{studentId}', 'show')", $routeContents);
        self::assertStringNotContainsString("Route::post('/', 'store')", $routeContents);
        self::assertStringNotContainsString("Route::post('bulk', 'bulkUpsert')", $routeContents);

        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Queries/Students/GetAcademicStudentsListQuery.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Application/DTO/Students/IndexStudentData.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Presentation/Http/Requests/Students/IndexStudentRequest.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Domain/Contracts/Students/AcademicStudentsRepositoryInterface.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Infrastructure/Repositories/Students/EloquentAcademicStudentsRepository.php');

        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Queries/Students/GetAcademicStudentsDetailQuery.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Services/Students/AcademicStudentsMutationService.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Actions/Students/CreateAcademicStudentsAction.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Presentation/Http/Requests/Students/StoreStudentRequest.php');

        $policyContents = $filesystem->get($basePath.'/app/Modules/Academic/Domain/Policies/Students/AcademicStudentsPolicy.php');
        self::assertStringContainsString('public function viewAny(', $policyContents);
        self::assertStringNotContainsString('public function view(', $policyContents);
        self::assertStringNotContainsString('public function create(', $policyContents);
        self::assertStringNotContainsString('public function update(', $policyContents);
        self::assertStringNotContainsString('public function delete(', $policyContents);
    }

    public function test_it_generates_only_show_artifacts_when_action_is_show(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v3-show-only-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new FakeSchemaInspectorV3(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $generator->generate(new CrudScaffoldV3Options(
            module: 'Academic',
            tables: ['public.academic_students'],
            route: 'students',
            actions: ['show'],
        ));

        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Queries/Students/GetAcademicStudentsDetailQuery.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Queries/Students/GetAcademicStudentsListQuery.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Domain/Contracts/Students/AcademicStudentsRepositoryInterface.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Services/Students/AcademicStudentsMutationService.php');

        $controllerContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Http/Controllers/Students/StudentsController.php');
        self::assertStringContainsString('public function show(', $controllerContents);
        self::assertStringNotContainsString('public function index(', $controllerContents);

        $policyContents = $filesystem->get($basePath.'/app/Modules/Academic/Domain/Policies/Students/AcademicStudentsPolicy.php');
        self::assertStringContainsString('public function view(', $policyContents);
        self::assertStringNotContainsString('public function viewAny(', $policyContents);
    }

    public function test_it_generates_index_and_show_without_write_artifacts_when_action_is_index_and_show(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v3-index-show-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new FakeSchemaInspectorV3(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $generator->generate(new CrudScaffoldV3Options(
            module: 'Academic',
            tables: ['public.academic_students'],
            route: 'students',
            actions: ['index', 'show'],
            bulkEnabled: true,
        ));

        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Queries/Students/GetAcademicStudentsListQuery.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Queries/Students/GetAcademicStudentsDetailQuery.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Presentation/Http/Requests/Students/IndexStudentRequest.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Actions/Students/CreateAcademicStudentsAction.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Actions/Students/UpdateAcademicStudentsAction.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Actions/Students/DeleteAcademicStudentsAction.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Actions/Students/BulkUpsertAcademicStudentsAction.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Services/Students/AcademicStudentsMutationService.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Presentation/Http/Requests/Students/BulkUpsertStudentRequest.php');
    }

    public function test_it_uses_leaf_route_name_for_controller_when_route_contains_dashes(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v3-route-leaf-controller-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new FakeSchemaInspectorV3(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $generator->generate(new CrudScaffoldV3Options(
            module: 'Academic',
            tables: ['public.academic_students'],
            route: 'beasiswa/master-beasiswa',
            folder: 'Beasiswa',
            actions: ['index', 'show'],
        ));

        self::assertFileExists($basePath.'/app/Modules/Academic/Presentation/Http/Controllers/Beasiswa/MasterBeasiswaController.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Presentation/Http/Controllers/Beasiswa/StudentController.php');

        $routeContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Routes/Beasiswa/MasterBeasiswa.php');
        self::assertStringContainsString('use App\\Modules\\Academic\\Presentation\\Http\\Controllers\\Beasiswa\\MasterBeasiswaController;', $routeContents);
        self::assertStringContainsString('->controller(MasterBeasiswaController::class)', $routeContents);

        self::assertFileExists($basePath.'/app/Modules/Academic/Presentation/Http/Requests/Beasiswa/IndexStudentRequest.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Queries/Beasiswa/GetAcademicStudentsListQuery.php');
    }

    public function test_it_fails_fast_when_full_scaffold_cannot_resolve_related_model_namespace(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v3-related-model-fail-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV3Generator(
            inspector: new CrossModuleFullScaffoldSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Relasi [id_ref_agama] pada tabel [hr_biodata] mengarah ke tabel [m_ref_data]');

        $generator->generate(new CrudScaffoldV3Options(
            module: 'HR',
            tables: ['public.hr_biodata'],
            mode: 'create-new',
            route: 'profile/biodata',
            folder: 'Profile',
        ));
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

final class FakeMasterSchemaInspectorV3 implements SchemaInspectorInterface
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

final class CrossModuleFullScaffoldSchemaInspector implements SchemaInspectorInterface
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

final class FakeSchemaInspectorV3 implements SchemaInspectorInterface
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
