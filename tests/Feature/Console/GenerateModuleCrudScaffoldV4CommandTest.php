<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV4Generator;
use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Tests\TestCase;

final class GenerateModuleCrudScaffoldV4CommandTest extends TestCase
{
    public function test_command_shortens_route_parameters_that_exceed_symfony_limit(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-short-route-parameter-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleLongRouteParameterSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'Academic',
            '--table' => ['public.academic_student_activity_logbook_documentations'],
            '--route' => 'activity/logbook/documentations',
            '--folder' => 'Activity',
            '--action' => 'show,update,destroy',
            '--bulk' => '0',
            '--force' => true,
        ])
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        $routePath = $basePath.'/app/Modules/Academic/Presentation/Routes/Activity/Documentations.php';
        $controllerPath = $basePath.'/app/Modules/Academic/Presentation/Http/Controllers/Activity/DocumentationsController.php';
        $requestPath = $basePath.'/app/Modules/Academic/Presentation/Http/Requests/Activity/UpdateStudentActivityLogbookDocumentationRequest.php';
        $routeContents = $filesystem->get($routePath);
        $controllerContents = $filesystem->get($controllerPath);
        $requestContents = $filesystem->get($requestPath);

        self::assertStringContainsString("Route::get('{documentationId}', 'show')", $routeContents);
        self::assertStringContainsString("->whereNumber('documentationId')", $routeContents);
        self::assertStringContainsString('string $documentationId,', $controllerContents);
        self::assertStringContainsString("\$entityId = (string) \$this->route('documentationId');", $requestContents);
        self::assertStringNotContainsString('studentActivityLogbookDocumentationId', $routeContents.$controllerContents.$requestContents);

        preg_match_all('/\{([A-Za-z_][A-Za-z0-9_]*)\}/', $routeContents, $matches);
        foreach ($matches[1] as $parameterName) {
            self::assertLessThanOrEqual(32, strlen($parameterName));
        }

        $this->assertPhpLintSuccessful($routePath);
        $this->assertPhpLintSuccessful($controllerPath);
        $this->assertPhpLintSuccessful($requestPath);
    }

    public function test_command_generates_v4_scaffold_with_new_logic_layer_naming(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-command-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleFakeSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'Academic',
            '--table' => ['public.academic_students'],
            '--route' => 'students',
            '--folder' => 'Students',
            '--action' => 'index,show,store',
            '--force' => true,
        ])
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Academic/Infrastructure/Eloquent/Students/AcademicStudents.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Queries/Students/GetAcademicStudentsListQuery.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Queries/Students/GetAcademicStudentsDetailQuery.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Actions/Students/CreateAcademicStudentsAction.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Services/Students/AcademicStudentsMutationService.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Domain/Contracts/Students/AcademicStudentsRepositoryInterface.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Domain/Support/Students/StudentSearchCatalog.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Domain/Support/Students/StudentSortCatalog.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Infrastructure/Repositories/Students/EloquentAcademicStudentsRepository.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Domain/Policies/Students/AcademicStudentsPolicy.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Presentation/Http/Controllers/Students/StudentsController.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Presentation/Http/Requests/Students/StoreStudentRequest.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Presentation/Http/Resources/Students/AcademicStudentsResource.php');

        $providerPath = $basePath.'/app/Modules/Academic/Infrastructure/AcademicServiceProvider.php';
        $modelPath = $basePath.'/app/Modules/Academic/Infrastructure/Eloquent/Students/AcademicStudents.php';
        $searchCatalogPath = $basePath.'/app/Modules/Academic/Domain/Support/Students/StudentSearchCatalog.php';
        $sortCatalogPath = $basePath.'/app/Modules/Academic/Domain/Support/Students/StudentSortCatalog.php';
        $repositoryPath = $basePath.'/app/Modules/Academic/Infrastructure/Repositories/Students/EloquentAcademicStudentsRepository.php';
        $indexQueryPath = $basePath.'/app/Modules/Academic/Application/Queries/Students/GetAcademicStudentsListQuery.php';
        $resourcePath = $basePath.'/app/Modules/Academic/Presentation/Http/Resources/Students/AcademicStudentsResource.php';
        $storeRequestPath = $basePath.'/app/Modules/Academic/Presentation/Http/Requests/Students/StoreStudentRequest.php';
        $providerContents = $filesystem->get($providerPath);
        $modelContents = $filesystem->get($modelPath);
        $searchCatalogContents = $filesystem->get($searchCatalogPath);
        $sortCatalogContents = $filesystem->get($sortCatalogPath);
        $repositoryContents = $filesystem->get($repositoryPath);
        $indexQueryContents = $filesystem->get($indexQueryPath);
        $resourceContents = $filesystem->get($resourcePath);
        $storeRequestContents = $filesystem->get($storeRequestPath);
        $indexRequestContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Http/Requests/Students/IndexStudentRequest.php');

        self::assertStringContainsString('use App\\Modules\\Academic\\Domain\\Contracts\\Students\\AcademicStudentsRepositoryInterface;', $providerContents);
        self::assertStringContainsString('use App\\Modules\\Academic\\Infrastructure\\Repositories\\Students\\EloquentAcademicStudentsRepository;', $providerContents);
        self::assertStringContainsString('use App\\Modules\\Academic\\Infrastructure\\Eloquent\\Students\\AcademicStudents;', $providerContents);
        self::assertStringContainsString('use App\\Modules\\Academic\\Domain\\Policies\\Students\\AcademicStudentsPolicy;', $providerContents);
        self::assertStringContainsString('$this->app->bind(AcademicStudentsRepositoryInterface::class, EloquentAcademicStudentsRepository::class);', $providerContents);
        self::assertStringContainsString('AcademicStudents::class => AcademicStudentsPolicy::class,', $providerContents);
        self::assertStringContainsString("'birth_date' => 'date',", $modelContents);
        self::assertStringContainsString("'created_at' => 'datetime',", $modelContents);
        self::assertStringContainsString("\$query = AcademicStudents::with('academicDepartments');", $repositoryContents);
        self::assertStringContainsString("'academicDepartments' => \$this->resource->academicDepartments,", $resourceContents);
        self::assertStringContainsString("private const FILTERABLE_COLUMNS = [", $repositoryContents);
        self::assertStringContainsString("private const TEXT_SEARCH_COLUMNS = [", $repositoryContents);
        self::assertStringContainsString('use App\\Core\\Application\\Support\\EloquentQuery\\EloquentCriteriaSearchApplier;', $repositoryContents);
        self::assertStringContainsString('use App\\Core\\Application\\Support\\EloquentQuery\\EloquentRelationSortApplier;', $repositoryContents);
        self::assertStringContainsString('use App\\Modules\\Academic\\Domain\\Support\\Students\\StudentSearchCatalog;', $repositoryContents);
        self::assertStringContainsString('use App\\Modules\\Academic\\Domain\\Support\\Students\\StudentSortCatalog;', $repositoryContents);
        self::assertStringContainsString("\$this->searchApplier->apply(", $repositoryContents);
        self::assertStringContainsString("searchableMap: StudentSearchCatalog::searchableMap(),", $repositoryContents);
        self::assertStringContainsString("\$this->sortApplier->apply(", $repositoryContents);
        self::assertStringNotContainsString("private function applySearch", $repositoryContents);
        self::assertStringNotContainsString("private function applySort", $repositoryContents);
        self::assertStringContainsString("final class StudentSearchCatalog", $searchCatalogContents);
        self::assertStringContainsString("private const SEARCHABLE_MAP = [", $searchCatalogContents);
        self::assertStringContainsString("'name' => [", $searchCatalogContents);
        self::assertStringContainsString("'mode' => 'text',", $searchCatalogContents);
        self::assertStringContainsString("final class StudentSortCatalog", $sortCatalogContents);
        self::assertStringContainsString("private const SORTABLE_MAP = [", $sortCatalogContents);
        self::assertStringContainsString("use App\\Modules\\Academic\\Domain\\Support\\Students\\StudentSearchCatalog;", $indexQueryContents);
        self::assertStringContainsString("use App\\Modules\\Academic\\Domain\\Support\\Students\\StudentSortCatalog;", $indexQueryContents);
        self::assertStringContainsString("\$searchableKeys = StudentSearchCatalog::searchableKeys();", $indexQueryContents);
        self::assertStringContainsString("StudentSortCatalog::sortableKeys()", $indexQueryContents);
        self::assertStringNotContainsString("private const SORTABLE_FIELDS = [", $indexQueryContents);
        self::assertStringContainsString("use App\\Modules\\Academic\\Domain\\Support\\Students\\StudentSearchCatalog;", $indexRequestContents);
        self::assertStringContainsString("'search_name' => ['sometimes', 'nullable', 'string', 'max:150'],", $indexRequestContents);
        self::assertStringContainsString("'search_from_birth_date' => ['sometimes', 'nullable', 'date'],", $indexRequestContents);
        self::assertStringContainsString("'search_to_birth_date' => ['sometimes', 'nullable', 'date'],", $indexRequestContents);
        self::assertStringContainsString("filters: \$this->resolvedFilters(),", $indexRequestContents);
        self::assertStringContainsString("foreach (StudentSearchCatalog::searchableKeys() as \$field) {", $indexRequestContents);
        self::assertStringContainsString("\$value = \$this->validated('search_'.\$field, null);", $indexRequestContents);
        self::assertStringContainsString("\$from = \$this->validated('search_from_'.\$field, null);", $indexRequestContents);
        self::assertStringNotContainsString("\n            ;", $repositoryContents);
        self::assertStringContainsString("private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];", $storeRequestContents);
        self::assertStringContainsString("// 'id' => ['prohibited'],", $storeRequestContents);
        self::assertStringContainsString("// 'created_at' => ['prohibited'],", $storeRequestContents);
        self::assertStringContainsString("// 'updated_at' => ['prohibited'],", $storeRequestContents);
        self::assertStringContainsString("// 'deleted_at' => ['prohibited'],", $storeRequestContents);
        self::assertStringContainsString("'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],", $indexRequestContents);
        self::assertStringContainsString("'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],", $indexRequestContents);
        self::assertStringContainsString("sortDirection: \$this->validated('sort_direction', \$this->validated('sort_order', null)),", $indexRequestContents);
        self::assertStringNotContainsString('_preview', $resourceContents);

        $this->assertPhpLintSuccessful($providerPath);
        $this->assertPhpLintSuccessful($modelPath);
        $this->assertPhpLintSuccessful($searchCatalogPath);
        $this->assertPhpLintSuccessful($sortCatalogPath);
        $this->assertPhpLintSuccessful($repositoryPath);
        $this->assertPhpLintSuccessful($indexQueryPath);
        $this->assertPhpLintSuccessful($resourcePath);
        $this->assertPhpLintSuccessful($storeRequestPath);
        $this->assertPhpLintSuccessful($basePath.'/app/Modules/Academic/Presentation/Http/Requests/Students/IndexStudentRequest.php');
    }

    public function test_command_without_folder_generates_all_v4_artifacts_in_root_paths(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-root-default-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleFakeSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'Academic',
            '--table' => ['public.academic_students'],
            '--route' => 'students',
            '--action' => 'index,show,store',
            '--force' => true,
        ])
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Academic/Infrastructure/Eloquent/AcademicStudents.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Queries/GetAcademicStudentsListQuery.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Queries/GetAcademicStudentsDetailQuery.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Actions/CreateAcademicStudentsAction.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Application/Services/AcademicStudentsMutationService.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Domain/Contracts/AcademicStudentsRepositoryInterface.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Infrastructure/Repositories/EloquentAcademicStudentsRepository.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Domain/Policies/AcademicStudentsPolicy.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Presentation/Http/Controllers/StudentsController.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Presentation/Http/Requests/StoreStudentRequest.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Presentation/Http/Resources/AcademicStudentsResource.php');
        self::assertFileExists($basePath.'/app/Modules/Academic/Presentation/Routes/Students.php');

        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Infrastructure/Eloquent/Profile/AcademicStudents.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Application/Queries/Profile/GetAcademicStudentsDetailQuery.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Presentation/Http/Controllers/Profile/StudentsController.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Academic/Presentation/Routes/Profile/Students.php');

        $routeContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Routes/Students.php');
        $storeRequestContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Http/Requests/StoreStudentRequest.php');
        $indexRequestContents = $filesystem->get($basePath.'/app/Modules/Academic/Presentation/Http/Requests/IndexStudentRequest.php');
        self::assertStringContainsString("Route::prefix('students')", $routeContents);
        self::assertStringContainsString("->name('students.')", $routeContents);
        self::assertStringContainsString("private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];", $storeRequestContents);
        self::assertStringContainsString("// 'id' => ['prohibited'],", $storeRequestContents);
        self::assertStringContainsString("// 'created_at' => ['prohibited'],", $storeRequestContents);
        self::assertStringContainsString("// 'updated_at' => ['prohibited'],", $storeRequestContents);
        self::assertStringContainsString("// 'deleted_at' => ['prohibited'],", $storeRequestContents);
        self::assertStringContainsString("'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],", $indexRequestContents);
        self::assertStringContainsString("sortDirection: \$this->validated('sort_direction', \$this->validated('sort_order', null)),", $indexRequestContents);
        self::assertStringContainsString("'search_name' => ['sometimes', 'nullable', 'string', 'max:150'],", $indexRequestContents);
        self::assertStringContainsString("'search_from_birth_date' => ['sometimes', 'nullable', 'date'],", $indexRequestContents);
        self::assertStringContainsString("'search_to_birth_date' => ['sometimes', 'nullable', 'date'],", $indexRequestContents);
        self::assertStringContainsString("filters: \$this->resolvedFilters(),", $indexRequestContents);
    }

    public function test_command_generates_query_without_eager_loading_when_model_has_only_has_many_relations(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-has-many-only-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleFakeSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'Academic',
            '--table' => ['public.academic_departments'],
            '--route' => 'departments',
            '--folder' => 'Students',
            '--action' => 'index,show,store',
            '--force' => true,
        ])
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        $repositoryPath = $basePath.'/app/Modules/Academic/Infrastructure/Repositories/Students/EloquentAcademicDepartmentsRepository.php';
        $resourcePath = $basePath.'/app/Modules/Academic/Presentation/Http/Resources/Students/AcademicDepartmentsResource.php';
        $repositoryContents = $filesystem->get($repositoryPath);
        $resourceContents = $filesystem->get($resourcePath);

        self::assertStringContainsString("\$query = AcademicDepartments::query();", $repositoryContents);
        self::assertStringNotContainsString("AcademicDepartments::with('academicStudents')", $repositoryContents);
        self::assertStringNotContainsString("AcademicDepartments::with(['academicStudents'])", $repositoryContents);
        self::assertStringNotContainsString("'academicStudents' => \$this->resource->academicStudents,", $resourceContents);

        $this->assertPhpLintSuccessful($repositoryPath);
        $this->assertPhpLintSuccessful($resourcePath);
    }

    public function test_command_generates_boolean_string_normalization_from_boolean_schema_columns(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-boolean-normalization-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleBooleanSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'Academic',
            '--table' => ['public.feature_flags'],
            '--route' => 'feature-flags',
            '--folder' => 'Config',
            '--action' => 'store,update',
            '--force' => true,
        ])
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        $storeRequestPath = $basePath.'/app/Modules/Academic/Presentation/Http/Requests/Config/StoreFeatureFlagRequest.php';
        $updateRequestPath = $basePath.'/app/Modules/Academic/Presentation/Http/Requests/Config/UpdateFeatureFlagRequest.php';
        $createActionPath = $basePath.'/app/Modules/Academic/Application/Actions/Config/CreateFeatureFlagsAction.php';
        $updateActionPath = $basePath.'/app/Modules/Academic/Application/Actions/Config/UpdateFeatureFlagsAction.php';
        $storeRequestContents = $filesystem->get($storeRequestPath);
        $updateRequestContents = $filesystem->get($updateRequestPath);
        $createActionContents = $filesystem->get($createActionPath);
        $updateActionContents = $filesystem->get($updateActionPath);

        self::assertStringContainsString("'is_active' => ['sometimes', 'boolean'],", $storeRequestContents);
        self::assertStringContainsString("\$normalizedIsActive = filter_var(", $storeRequestContents);
        self::assertStringContainsString("FILTER_VALIDATE_BOOLEAN,", $storeRequestContents);
        self::assertStringContainsString("FILTER_NULL_ON_FAILURE,", $storeRequestContents);
        self::assertStringContainsString("'is_active' => \$normalizedIsActive,", $storeRequestContents);

        self::assertStringContainsString("'is_active' => ['sometimes', 'boolean'],", $updateRequestContents);
        self::assertStringContainsString("\$normalizedIsActive = filter_var(", $updateRequestContents);
        self::assertStringContainsString("'is_active' => \$normalizedIsActive,", $updateRequestContents);
        self::assertStringContainsString('use App\\Modules\\IAM\\Application\\Services\\IamAuditActorResolver;', $createActionContents);
        self::assertStringContainsString('private IamAuditActorResolver $auditActorResolver,', $createActionContents);
        self::assertStringContainsString("\$model->created_by = \$this->auditActorResolver->resolve(\$actorId, 'created_by');", $createActionContents);
        self::assertStringContainsString("\$model->updated_by = \$this->auditActorResolver->resolve(\$actorId, 'updated_by');", $createActionContents);
        self::assertStringContainsString('use App\\Modules\\IAM\\Application\\Services\\IamAuditActorResolver;', $updateActionContents);
        self::assertStringContainsString('private IamAuditActorResolver $auditActorResolver,', $updateActionContents);
        self::assertStringContainsString("\$model->updated_by = \$this->auditActorResolver->resolve(\$actorId, 'updated_by');", $updateActionContents);

        $this->assertPhpLintSuccessful($storeRequestPath);
        $this->assertPhpLintSuccessful($updateRequestPath);
        $this->assertPhpLintSuccessful($createActionPath);
        $this->assertPhpLintSuccessful($updateActionPath);
    }

    public function test_command_generates_index_request_boolean_query_normalization_via_shared_trait(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-index-boolean-normalization-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleBooleanSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'Academic',
            '--table' => ['public.feature_flags'],
            '--route' => 'feature-flags',
            '--folder' => 'Config',
            '--action' => 'index',
            '--force' => true,
        ])
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        $indexRequestPath = $basePath.'/app/Modules/Academic/Presentation/Http/Requests/Config/IndexFeatureFlagRequest.php';
        $indexRequestContents = $filesystem->get($indexRequestPath);

        self::assertStringContainsString('use App\\Core\\Shared\\Traits\\NormalizesBooleanRequestInput;', $indexRequestContents);
        self::assertStringContainsString('use NormalizesBooleanRequestInput;', $indexRequestContents);
        self::assertStringContainsString('protected function prepareForValidation(): void', $indexRequestContents);
        self::assertStringContainsString("\$this->normalizeBooleanInputs([", $indexRequestContents);
        self::assertStringContainsString("'is_active',", $indexRequestContents);
        self::assertStringContainsString("'search_is_active',", $indexRequestContents);

        $this->assertPhpLintSuccessful($indexRequestPath);
    }

    public function test_command_accepts_bootstrap_providers_file_that_returns_variable_provider_array(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-bootstrap-variable-return-'.bin2hex(random_bytes(6));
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

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleFakeSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'Academic',
            '--table' => ['public.academic_students'],
            '--route' => 'students',
            '--folder' => 'Students',
            '--action' => 'index,show,store',
            '--force' => true,
        ])
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        $providers = $filesystem->get($bootstrapPath);
        self::assertStringContainsString('App\\Modules\\Academic\\Infrastructure\\AcademicServiceProvider::class,', $providers);
        self::assertStringContainsString('App\\Core\\Infrastructure\\Providers\\CoreServiceProvider::class,', $providers);
        self::assertStringContainsString('App\\Providers\\AppServiceProvider::class,', $providers);
    }

    public function test_command_reuses_existing_migration_file_for_same_table(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-migration-reuse-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleFakeSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $params = [
            'module' => 'Academic',
            '--table' => ['public.academic_students'],
            '--route' => 'students',
            '--folder' => 'Students',
            '--action' => 'index,show,store',
            '--force' => true,
        ];

        $this->artisan('core:module:scaffoldv4', $params)
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        $this->artisan('core:module:scaffoldv4', $params)
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        $migrationFiles = glob($basePath.'/app/Modules/Academic/Infrastructure/Migrations/Students/*_create_academic_students_table.php');
        self::assertIsArray($migrationFiles);
        self::assertCount(1, $migrationFiles);
    }

    public function test_command_incrementally_restores_provider_imports_without_duplicating_bindings(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-provider-normalize-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleFakeSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $params = [
            'module' => 'Academic',
            '--table' => ['public.academic_students'],
            '--route' => 'students',
            '--folder' => 'Students',
            '--action' => 'index,show,store',
            '--force' => true,
        ];

        $this->artisan('core:module:scaffoldv4', $params)
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        $providerPath = $basePath.'/app/Modules/Academic/Infrastructure/AcademicServiceProvider.php';
        $providerContents = $filesystem->get($providerPath);
        $providerContents = str_replace([
            "use App\\Modules\\Academic\\Domain\\Contracts\\Students\\AcademicStudentsRepositoryInterface;\n",
            "use App\\Modules\\Academic\\Infrastructure\\Repositories\\Students\\EloquentAcademicStudentsRepository;\n",
            "use App\\Modules\\Academic\\Infrastructure\\Eloquent\\Students\\AcademicStudents;\n",
            "use App\\Modules\\Academic\\Domain\\Policies\\Students\\AcademicStudentsPolicy;\n",
        ], '', $providerContents);
        $filesystem->put($providerPath, $providerContents);

        $this->artisan('core:module:scaffoldv4', $params)
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        $providerContents = $filesystem->get($providerPath);

        self::assertSame(1, substr_count($providerContents, 'use App\\Modules\\Academic\\Domain\\Contracts\\Students\\AcademicStudentsRepositoryInterface;'));
        self::assertSame(1, substr_count($providerContents, 'use App\\Modules\\Academic\\Infrastructure\\Repositories\\Students\\EloquentAcademicStudentsRepository;'));
        self::assertSame(1, substr_count($providerContents, 'use App\\Modules\\Academic\\Infrastructure\\Eloquent\\Students\\AcademicStudents;'));
        self::assertSame(1, substr_count($providerContents, 'use App\\Modules\\Academic\\Domain\\Policies\\Students\\AcademicStudentsPolicy;'));
        self::assertSame(1, substr_count($providerContents, '$this->app->bind(AcademicStudentsRepositoryInterface::class, EloquentAcademicStudentsRepository::class);'));
        self::assertSame(1, substr_count($providerContents, 'AcademicStudents::class => AcademicStudentsPolicy::class,'));

        $this->assertPhpLintSuccessful($providerPath);
    }

    public function test_command_incrementally_restores_provider_binding_and_policy_when_provider_has_trailing_whitespace(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-provider-whitespace-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleFakeSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $params = [
            'module' => 'Academic',
            '--table' => ['public.academic_students'],
            '--route' => 'students',
            '--folder' => 'Students',
            '--action' => 'index,show,store',
            '--force' => true,
        ];

        $this->artisan('core:module:scaffoldv4', $params)
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        $providerPath = $basePath.'/app/Modules/Academic/Infrastructure/AcademicServiceProvider.php';
        $providerContents = $filesystem->get($providerPath);
        $providerContents = str_replace(
            [
                "        \$this->app->bind(AcademicStudentsRepositoryInterface::class, EloquentAcademicStudentsRepository::class);\n",
                "            AcademicStudents::class => AcademicStudentsPolicy::class,\n",
                "    {\n",
                "        \$policies = [\n",
            ],
            [
                '',
                '',
                "    {        \n",
                "        \$policies = [            \n",
            ],
            $providerContents,
        );
        $filesystem->put($providerPath, $providerContents);

        $this->artisan('core:module:scaffoldv4', $params)
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        $providerContents = $filesystem->get($providerPath);

        self::assertSame(1, substr_count($providerContents, '$this->app->bind(AcademicStudentsRepositoryInterface::class, EloquentAcademicStudentsRepository::class);'));
        self::assertSame(1, substr_count($providerContents, 'AcademicStudents::class => AcademicStudentsPolicy::class,'));

        $this->assertPhpLintSuccessful($providerPath);
    }

    public function test_command_interactively_generates_missing_dependency_model_before_scaffold(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-interactive-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleCrossModuleScaffoldInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'HR',
            '--table' => ['public.hr_biodata'],
            '--route' => 'profile/biodata',
            '--folder' => 'Profile',
            '--action' => 'index,show,store',
            '--interactive' => '1',
            '--force' => true,
        ])
            ->expectsQuestion('Pilih mode generation untuk tabel [m_ref_data] (1=scaffold, 2=model only)', '2')
            ->expectsQuestion('Module target untuk tabel [m_ref_data]', 'Master')
            ->expectsQuestion('Folder target untuk tabel [m_ref_data] (kosongkan untuk root Eloquent)', 'Global')
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefData.php');
        self::assertFileExists($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php');
        self::assertFileExists($basePath.'/app/Modules/HR/Application/Queries/Profile/GetHrBiodataDetailQuery.php');
        self::assertFileExists($basePath.'/app/Modules/HR/Domain/Policies/Profile/HrBiodataPolicy.php');
        self::assertFileExists($basePath.'/app/Modules/HR/Presentation/Http/Controllers/Profile/BiodataController.php');

        $modelContents = $filesystem->get($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php');
        self::assertStringContainsString('use App\\Modules\\Master\\Infrastructure\\Eloquent\\Global\\MRefData;', $modelContents);
    }

    public function test_command_generates_eager_loading_for_multiple_belongs_to_relations(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-multi-belongs-to-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleMultiDirectScaffoldInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'HR',
            '--table' => ['public.hr_biodata'],
            '--route' => 'profile/biodata',
            '--folder' => 'Profile',
            '--action' => 'index,show,store',
            '--interactive' => '1',
            '--force' => true,
        ])
            ->expectsQuestion('Pilih mode generation untuk tabel [m_ref_data] (1=scaffold, 2=model only)', '2')
            ->expectsQuestion('Module target untuk tabel [m_ref_data]', 'Master')
            ->expectsQuestion('Folder target untuk tabel [m_ref_data] (kosongkan untuk root Eloquent)', 'Global')
            ->expectsQuestion('Pilih mode generation untuk tabel [m_status] (1=scaffold, 2=model only)', '2')
            ->expectsQuestion('Module target untuk tabel [m_status]', 'Master')
            ->expectsQuestion('Folder target untuk tabel [m_status] (kosongkan untuk root Eloquent)', 'Global')
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        $repositoryPath = $basePath.'/app/Modules/HR/Infrastructure/Repositories/Profile/EloquentHrBiodataRepository.php';
        $resourcePath = $basePath.'/app/Modules/HR/Presentation/Http/Resources/Profile/HrBiodataResource.php';
        $repositoryContents = $filesystem->get($repositoryPath);
        $resourceContents = $filesystem->get($resourcePath);

        self::assertStringContainsString("\$query = HrBiodata::with([\n    'refAgama',\n    'status',\n]);", $repositoryContents);
        self::assertStringContainsString("'refAgama' => \$this->resource->refAgama,", $resourceContents);
        self::assertStringContainsString("'status' => \$this->resource->status,", $resourceContents);

        $this->assertPhpLintSuccessful($repositoryPath);
        $this->assertPhpLintSuccessful($resourcePath);
    }

    public function test_command_by_default_generates_only_root_scaffold_and_reports_missing_dependencies(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-semi-default-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleRecursiveScaffoldInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'HR',
            '--table' => ['public.hr_biodata'],
            '--route' => 'profile/biodata',
            '--folder' => 'Profile',
            '--action' => 'index,show,store',
            '--force' => true,
        ])
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->expectsOutputToContain('Failed dependencies:')
            ->expectsOutputToContain('[failed-dependency] m_ref_data')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefData.php');

        $modelContents = $filesystem->get($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php');
        self::assertStringNotContainsString('use App\\Modules\\Master\\Infrastructure\\Eloquent\\Global\\MRefData;', $modelContents);
        self::assertStringNotContainsString('public function refAgama(): BelongsTo', $modelContents);
    }

    public function test_command_reports_unique_failed_dependency_tables_without_false_self_reference(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-unique-failed-dependencies-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleUniqueFailedDependencyScaffoldInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $command = $this->app->make(\App\Core\Application\Commands\GenerateModuleCrudScaffoldV4Command::class);
        $command->setLaravel($this->app);

        $tester = new \Symfony\Component\Console\Tester\CommandTester($command);
        $exitCode = $tester->execute([
            'module' => 'HR',
            '--table' => ['public.hr_biodata'],
            '--route' => 'profile/biodata',
            '--folder' => 'Profile',
            '--action' => 'index,show,store',
            '--force' => true,
        ], ['interactive' => false]);

        self::assertSame(0, $exitCode);

        $display = $tester->getDisplay();
        self::assertStringContainsString('[failed-dependency] m_ref_data', $display);
        self::assertStringContainsString('[failed-dependency] hr_jenis', $display);
        self::assertStringContainsString('[failed-dependency] hr_biodata_attachment', $display);
        self::assertStringNotContainsString('[failed-dependency] file', $display);
        self::assertSame(0, preg_match_all('/^\s+\[failed-dependency\] hr_biodata$/m', $display));
        self::assertSame(1, substr_count($display, '[failed-dependency] m_ref_data'));
    }

    public function test_command_generates_file_uploader_scaffold_for_file_foreign_keys(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-file-uploader-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleUniqueFailedDependencyScaffoldInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'HR',
            '--table' => ['public.hr_biodata'],
            '--route' => 'profile/biodata',
            '--folder' => 'Profile',
            '--action' => 'index,show,store,update',
            '--force' => true,
        ])
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        $moduleBase = $this->firstMatchingDirectory($basePath.'/app/Modules', 'HR');
        $modelPath = $moduleBase.'/Infrastructure/Eloquent/Profile/HrBiodata.php';
        $requestDirectory = $moduleBase.'/Presentation/Http/Requests';
        $actionDirectory = $moduleBase.'/Application/Actions';
        $controllerDirectory = $moduleBase.'/Presentation/Http/Controllers';
        $resourceDirectory = $moduleBase.'/Presentation/Http/Resources';
        $storeRequestPath = $this->firstMatchingPathByPattern($requestDirectory, '/^Store.+Request\.php$/');
        $updateRequestPath = $this->firstMatchingPathByPattern($requestDirectory, '/^Update.+Request\.php$/');
        $createActionPath = $this->firstMatchingPathByPattern($actionDirectory, '/^Create.+Action\.php$/');
        $updateActionPath = $this->firstMatchingPathByPattern($actionDirectory, '/^Update.+Action\.php$/');
        $controllerPath = $this->firstMatchingPath($controllerDirectory, 'BiodataController.php');
        $resourcePath = $this->firstMatchingPath($resourceDirectory, 'HrBiodataResource.php');

        $modelContents = $filesystem->get($modelPath);
        $storeRequestContents = $filesystem->get($storeRequestPath);
        $updateRequestContents = $filesystem->get($updateRequestPath);
        $createActionContents = $filesystem->get($createActionPath);
        $updateActionContents = $filesystem->get($updateActionPath);
        $controllerContents = $filesystem->get($controllerPath);
        $resourceContents = $filesystem->get($resourcePath);

        self::assertStringContainsString('use App\\Modules\\Shared\\Infrastructure\\Eloquent\\Documents\\File;', $modelContents);
        self::assertStringContainsString("public function photo(): BelongsTo", $modelContents);
        self::assertStringContainsString("'id_photo_file' => [", $storeRequestContents);
        self::assertStringContainsString('use App\\Core\\Shared\\Support\\FileMimeTypes;', $storeRequestContents);
        self::assertStringContainsString("'mimes:'.implode(',', [", $storeRequestContents);
        self::assertStringContainsString('...FileMimeTypes::IMAGES,', $storeRequestContents);
        self::assertStringContainsString("public function idPhotoFile(): ?UploadedFile", $storeRequestContents);
        self::assertStringContainsString("'id_photo_file' => [", $updateRequestContents);
        self::assertStringContainsString('use App\\Core\\Shared\\Support\\FileMimeTypes;', $updateRequestContents);
        self::assertStringContainsString("'mimes:'.implode(',', [", $updateRequestContents);
        self::assertStringContainsString("public function idPhotoFile(): ?UploadedFile", $updateRequestContents);
        self::assertStringContainsString('use App\\Modules\\Shared\\Application\\Services\\SharedFileUploadService;', $createActionContents);
        self::assertStringContainsString('?UploadedFile $idPhotoFile = null', $createActionContents);
        self::assertStringContainsString("\$this->resolveUploadCategoryId('id_photo')", $createActionContents);
        self::assertStringContainsString("?UploadedFile \$idPhotoFile = null", $updateActionContents);
        self::assertStringContainsString("\$mode = \$model->id_photo !== null && (int) \$model->id_photo > 0 ? 'update' : 'insert';", $updateActionContents);
        self::assertStringContainsString("data: \$request->toData(),", $controllerContents);
        self::assertStringContainsString("actorId: \$request->header('X-Request-Id'),", $controllerContents);
        self::assertStringContainsString("idPhotoFile: \$request->idPhotoFile(),", $controllerContents);
        self::assertStringContainsString("id: (string) \$", $controllerContents);
        self::assertStringContainsString("'id_photo_preview' => \$this->resource->photo?->file_preview,", $resourceContents);

        $this->assertPhpLintSuccessful($modelPath);
        $this->assertPhpLintSuccessful($storeRequestPath);
        $this->assertPhpLintSuccessful($updateRequestPath);
        $this->assertPhpLintSuccessful($createActionPath);
        $this->assertPhpLintSuccessful($updateActionPath);
        $this->assertPhpLintSuccessful($controllerPath);
        $this->assertPhpLintSuccessful($resourcePath);
    }

    public function test_command_generates_scaffold_dependency_with_expanded_detail_prompt_mode(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-full-prompt-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleCrossModuleScaffoldInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'HR',
            '--table' => ['public.hr_biodata'],
            '--route' => 'profile/biodata',
            '--folder' => 'Profile',
            '--action' => 'index,show,store',
            '--interactive' => '1',
            '--force' => true,
        ])
            ->expectsQuestion('Pilih mode generation untuk tabel [m_ref_data] (1=scaffold, 2=model only)', '1')
            ->expectsQuestion('Module target untuk tabel [m_ref_data]', 'Master')
            ->expectsQuestion('Folder target untuk tabel [m_ref_data] (kosongkan untuk root)', 'Global')
            ->expectsQuestion('Route untuk scaffold tabel [m_ref_data]', 'referensi/ref-data')
            ->expectsQuestion('Bulk untuk tabel [m_ref_data] (1/0)', '1')
            ->expectsQuestion('Expand scaffold detail untuk tabel [m_ref_data] (1/0)', '1')
            ->expectsQuestion('Validation untuk tabel [m_ref_data] (1=on, 2=off)', '2')
            ->expectsQuestion('Actions untuk tabel [m_ref_data] (pisahkan dengan koma)', 'index,show,store')
            ->expectsQuestion('Statuses untuk tabel [m_ref_data] (kosongkan jika tidak ada)', '')
            ->expectsQuestion('Parent untuk tabel [m_ref_data] (kosongkan jika tidak subresource)', '')
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Master/Application/Actions/Global/BulkUpsertMRefDataAction.php');

        $requestContents = $filesystem->get($basePath.'/app/Modules/Master/Presentation/Http/Requests/Global/StoreMRefDataRequest.php');
        self::assertStringContainsString("'nama' => ['sometimes'],", $requestContents);
    }

    public function test_command_interactive_prompts_support_back_navigation_for_scaffold_flow(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-back-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleCrossModuleScaffoldInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'HR',
            '--table' => ['public.hr_biodata'],
            '--route' => 'profile/biodata',
            '--folder' => 'Profile',
            '--action' => 'index,show,store',
            '--interactive' => '1',
            '--force' => true,
        ])
            ->expectsQuestion('Pilih mode generation untuk tabel [m_ref_data] (1=scaffold, 2=model only)', '1')
            ->expectsQuestion('Module target untuk tabel [m_ref_data]', 'Wrong')
            ->expectsQuestion('Folder target untuk tabel [m_ref_data] (kosongkan untuk root)', 'back')
            ->expectsQuestion('Module target untuk tabel [m_ref_data]', 'Master')
            ->expectsQuestion('Folder target untuk tabel [m_ref_data] (kosongkan untuk root)', 'Global')
            ->expectsQuestion('Route untuk scaffold tabel [m_ref_data]', 'wrong/route')
            ->expectsQuestion('Bulk untuk tabel [m_ref_data] (1/0)', 'back')
            ->expectsQuestion('Route untuk scaffold tabel [m_ref_data]', 'referensi/ref-data')
            ->expectsQuestion('Bulk untuk tabel [m_ref_data] (1/0)', '1')
            ->expectsQuestion('Expand scaffold detail untuk tabel [m_ref_data] (1/0)', '1')
            ->expectsQuestion('Validation untuk tabel [m_ref_data] (1=on, 2=off)', '2')
            ->expectsQuestion('Actions untuk tabel [m_ref_data] (pisahkan dengan koma)', 'index,show,store')
            ->expectsQuestion('Statuses untuk tabel [m_ref_data] (kosongkan jika tidak ada)', '')
            ->expectsQuestion('Parent untuk tabel [m_ref_data] (kosongkan jika tidak subresource)', 'back')
            ->expectsQuestion('Statuses untuk tabel [m_ref_data] (kosongkan jika tidak ada)', '')
            ->expectsQuestion('Parent untuk tabel [m_ref_data] (kosongkan jika tidak subresource)', '')
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Master/Application/Actions/Global/BulkUpsertMRefDataAction.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Wrong');
    }

    public function test_command_continues_generating_other_first_level_scaffolds_when_one_has_nested_missing_dependency(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-multi-direct-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleMultiDirectScaffoldInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'HR',
            '--table' => ['public.hr_biodata'],
            '--route' => 'profile/biodata',
            '--folder' => 'Profile',
            '--action' => 'index,show,store',
            '--interactive' => '1',
            '--force' => true,
        ])
            ->expectsQuestion('Pilih mode generation untuk tabel [m_ref_data] (1=scaffold, 2=model only)', '1')
            ->expectsQuestion('Module target untuk tabel [m_ref_data]', 'Master')
            ->expectsQuestion('Folder target untuk tabel [m_ref_data] (kosongkan untuk root)', 'Global')
            ->expectsQuestion('Route untuk scaffold tabel [m_ref_data]', 'referensi/ref-data')
            ->expectsQuestion('Bulk untuk tabel [m_ref_data] (1/0)', '0')
            ->expectsQuestion('Expand scaffold detail untuk tabel [m_ref_data] (1/0)', '0')
            ->expectsQuestion('Pilih mode generation untuk tabel [m_status] (1=scaffold, 2=model only)', '2')
            ->expectsQuestion('Module target untuk tabel [m_status]', 'Master')
            ->expectsQuestion('Folder target untuk tabel [m_status] (kosongkan untuk root Eloquent)', 'Global')
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->expectsOutputToContain('Failed dependencies:')
            ->expectsOutputToContain('[failed-dependency] m_ref_kategori')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefData.php');
        self::assertFileExists($basePath.'/app/Modules/Master/Presentation/Http/Controllers/Global/RefDataController.php');
        self::assertFileExists($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MStatus.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefKategori.php');
    }

    public function test_command_interactive_option_one_on_non_interactive_console_follows_console_mode_without_prompt(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-option-one-non-interactive-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleCrossModuleScaffoldInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $command = $this->app->make(\App\Core\Application\Commands\GenerateModuleCrudScaffoldV4Command::class);
        $command->setLaravel($this->app);

        $tester = new \Symfony\Component\Console\Tester\CommandTester($command);
        $exitCode = $tester->execute([
            'module' => 'HR',
            '--table' => ['public.hr_biodata'],
            '--route' => 'profile/biodata',
            '--folder' => 'Profile',
            '--action' => 'index,show,store',
            '--interactive' => '1',
            '--force' => true,
        ], ['interactive' => false]);

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('Scaffold v4 generation completed.', $tester->getDisplay());
        self::assertStringContainsString('Failed dependencies:', $tester->getDisplay());
        self::assertStringNotContainsString('Gunakan console interaktif', $tester->getDisplay());
    }

    public function test_infer_interactive_scaffold_mode_returns_create_new_when_module_folder_missing(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-infer-create-new-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleCrossModuleScaffoldInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        self::assertSame('create-new', $generator->inferInteractiveScaffoldMode('Master', 'm_ref_data', 'Global'));
    }

    public function test_infer_interactive_scaffold_mode_returns_incremental_when_target_folder_exists(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-infer-incremental-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $filesystem->ensureDirectoryExists($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global');

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleCrossModuleScaffoldInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        self::assertSame('incremental', $generator->inferInteractiveScaffoldMode('Master', 'm_ref_data', 'Global'));
    }

    public function test_command_fails_with_alert_when_root_table_is_missing_from_physical_schema(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-missing-root-table-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleMissingRootTableSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'HR',
            '--table' => ['public.hr_biodata_missing'],
            '--route' => 'profile/biodata',
            '--folder' => 'Profile',
            '--action' => 'index,show,store',
            '--force' => true,
        ])
            ->expectsOutputToContain('Tabel [hr_biodata_missing] tidak ditemukan di schema fisik database aktif.')
            ->assertExitCode(1);

        self::assertFileDoesNotExist($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodataMissing.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/HR/Presentation/Http/Controllers/Profile/BiodataController.php');
    }

    public function test_command_rehomes_existing_route_require_into_auth_group_when_api_file_is_malformed(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-scaffold-v4-route-normalize-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists($basePath.'/bootstrap');
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");
        $this->seedAcademicDepartmentModel($filesystem, $basePath);

        $apiPath = $basePath.'/app/Modules/Academic/Presentation/Routes/api.php';
        $filesystem->ensureDirectoryExists(dirname($apiPath));
        $filesystem->put($apiPath, <<<'PHP'
<?php

use Illuminate\Support\Facades\Route;

Route::prefix('api/academic')
    ->name('academic.')
    ->middleware(['api', 'force.json', 'request.id', 'security.headers'])
    ->group(function (): void {
        Route::middleware(['auth:api'])->group(function (): void {
        });
            require __DIR__.'/Profile/Biodata.php';
    });
PHP);

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ConsoleFakeSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:scaffoldv4', [
            'module' => 'Academic',
            '--table' => ['public.academic_students'],
            '--route' => 'profile/biodata',
            '--folder' => 'Profile',
            '--action' => 'index,show,store',
            '--force' => true,
        ])
            ->expectsOutputToContain('Scaffold v4 generation completed.')
            ->assertExitCode(0);

        $apiContents = $filesystem->get($apiPath);

        self::assertStringContainsString(<<<'PHP'
Route::middleware(['auth:api'])->group(function (): void {
            require __DIR__.'/Profile/Biodata.php';
        });
PHP, $apiContents);
        self::assertSame(1, substr_count($apiContents, "require __DIR__.'/Profile/Biodata.php';"));
        self::assertStringNotContainsString(<<<'PHP'
        });
            require __DIR__.'/Profile/Biodata.php';
PHP, $apiContents);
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

    private function assertPhpLintSuccessful(string $path): void
    {
        $command = escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($path).' 2>&1';
        exec($command, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new RuntimeException("PHP lint failed for {$path}:\n".implode("\n", $output));
        }

        self::assertStringContainsString('No syntax errors detected', implode("\n", $output));
    }

    private function firstMatchingPath(string $directory, string $basename): string
    {
        $matches = [];

        if (is_dir($directory)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if (! $file instanceof \SplFileInfo || $file->getBasename() !== $basename) {
                    continue;
                }

                $matches[] = $file->getPathname();
            }
        }

        self::assertNotSame([], $matches, sprintf('Failed locating [%s] inside [%s].', $basename, $directory));

        return $matches[0];
    }

    private function firstMatchingDirectory(string $directory, string $basename): string
    {
        $matches = glob($directory.'/'.$basename) ?: [];

        if ($matches === []) {
            $matches = glob($directory.'/'.ucfirst(strtolower($basename))) ?: [];
        }

        self::assertNotSame([], $matches, sprintf('Failed locating directory [%s] inside [%s].', $basename, $directory));

        return $matches[0];
    }

    private function firstMatchingPathByPattern(string $directory, string $pattern): string
    {
        $matches = [];

        if (is_dir($directory)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if (! $file instanceof \SplFileInfo || preg_match($pattern, $file->getBasename()) !== 1) {
                    continue;
                }

                $matches[] = $file->getPathname();
            }
        }

        self::assertNotSame([], $matches, sprintf('Failed locating file matching [%s] inside [%s].', $pattern, $directory));

        sort($matches);

        return $matches[0];
    }
}

final class ConsoleLongRouteParameterSchemaInspectorV4 implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        $table = $this->normalizeTable($table);

        if ($table !== 'academic_student_activity_logbook_documentations') {
            throw new RuntimeException('Unknown table ['.$table.']');
        }

        return [
            'table' => $table,
            'columns' => [
                ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                ['name' => 'description', 'type_name' => 'varchar', 'type' => 'character varying(255)', 'nullable' => true, 'default' => null, 'auto_increment' => false],
            ],
            'indexes' => [
                ['name' => $table.'_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
            ],
            'foreign_keys' => [],
        ];
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['academic_student_activity_logbook_documentations'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return $this->normalizeTable($table) === 'academic_student_activity_logbook_documentations';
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

final class ConsoleFakeSchemaInspectorV4 implements SchemaInspectorInterface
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
                    ['name' => 'birth_date', 'type_name' => 'date', 'type' => 'date', 'nullable' => true, 'default' => null, 'auto_increment' => false],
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

final class ConsoleBooleanSchemaInspectorV4 implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        $table = $this->normalizeTable($table);

        return match ($table) {
            'feature_flags' => [
                'table' => 'feature_flags',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'name', 'type_name' => 'varchar', 'type' => 'character varying(150)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'is_active', 'type_name' => 'boolean', 'type' => 'boolean', 'nullable' => false, 'default' => true, 'auto_increment' => false],
                    ['name' => 'created_by', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'updated_by', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'created_at', 'type_name' => 'timestamptz', 'type' => 'timestamp with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'updated_at', 'type_name' => 'timestamptz', 'type' => 'timestamp with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'feature_flags_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
            default => throw new \RuntimeException('Unknown table ['.$table.']'),
        };
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['feature_flags'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return $this->normalizeTable($table) === 'feature_flags';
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

final class ConsoleCrossModuleScaffoldInspectorV4 implements SchemaInspectorInterface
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
                    ['name' => 'created_at', 'type_name' => 'timestamptz', 'type' => 'timestamp with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'updated_at', 'type_name' => 'timestamptz', 'type' => 'timestamp with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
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
            'm_ref_data' => [
                'table' => 'm_ref_data',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama', 'type_name' => 'varchar', 'type' => 'character varying(255)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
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
        return ['public.hr_biodata', 'public.m_ref_data'];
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

final class ConsoleRecursiveScaffoldInspectorV4 implements SchemaInspectorInterface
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
                    ['name' => 'created_at', 'type_name' => 'timestamptz', 'type' => 'timestamp with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'updated_at', 'type_name' => 'timestamptz', 'type' => 'timestamp with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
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
            'm_ref_data' => [
                'table' => 'm_ref_data',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama', 'type_name' => 'varchar', 'type' => 'character varying(255)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_ref_kategori', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'm_ref_data_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'm_ref_data_id_ref_kategori_foreign',
                        'columns' => ['id_ref_kategori'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'm_ref_kategori',
                        'foreign_columns' => ['id'],
                        'on_update' => 'no action',
                        'on_delete' => 'set null',
                    ],
                ],
            ],
            'm_ref_kategori' => [
                'table' => 'm_ref_kategori',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama', 'type_name' => 'varchar', 'type' => 'character varying(255)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'm_ref_kategori_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
            default => throw new \RuntimeException('Unknown table ['.$table.']'),
        };
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['public.hr_biodata', 'public.m_ref_data', 'public.m_ref_kategori'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return in_array($this->normalizeTable($table), ['hr_biodata', 'm_ref_data', 'm_ref_kategori'], true);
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

final class ConsoleMultiDirectScaffoldInspectorV4 implements SchemaInspectorInterface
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
                    ['name' => 'id_status', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'created_at', 'type_name' => 'timestamptz', 'type' => 'timestamp with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'updated_at', 'type_name' => 'timestamptz', 'type' => 'timestamp with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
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
                    [
                        'name' => 'hr_biodata_id_status_foreign',
                        'columns' => ['id_status'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'm_status',
                        'foreign_columns' => ['id'],
                        'on_update' => 'no action',
                        'on_delete' => 'set null',
                    ],
                ],
            ],
            'm_ref_data' => [
                'table' => 'm_ref_data',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama', 'type_name' => 'varchar', 'type' => 'character varying(255)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_ref_kategori', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'm_ref_data_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'm_ref_data_id_ref_kategori_foreign',
                        'columns' => ['id_ref_kategori'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'm_ref_kategori',
                        'foreign_columns' => ['id'],
                        'on_update' => 'no action',
                        'on_delete' => 'set null',
                    ],
                ],
            ],
            'm_status' => [
                'table' => 'm_status',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama', 'type_name' => 'varchar', 'type' => 'character varying(100)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'm_status_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
            'm_ref_kategori' => [
                'table' => 'm_ref_kategori',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama', 'type_name' => 'varchar', 'type' => 'character varying(255)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'm_ref_kategori_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
            default => throw new \RuntimeException('Unknown table ['.$table.']'),
        };
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['public.hr_biodata', 'public.m_ref_data', 'public.m_status', 'public.m_ref_kategori'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return in_array($this->normalizeTable($table), ['hr_biodata', 'm_ref_data', 'm_status', 'm_ref_kategori'], true);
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

final class ConsoleUniqueFailedDependencyScaffoldInspectorV4 implements SchemaInspectorInterface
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
                    ['name' => 'id_ref_marital', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_hr_jenis', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_photo', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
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
                    [
                        'name' => 'hr_biodata_id_ref_marital_foreign',
                        'columns' => ['id_ref_marital'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'm_ref_data',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'set null',
                    ],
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
                        'name' => 'hr_biodata_id_photo_foreign',
                        'columns' => ['id_photo'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'file',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'set null',
                    ],
                ],
            ],
            'hr_biodata_attachment' => [
                'table' => 'hr_biodata_attachment',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'id_hr_biodata', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_file', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'hr_biodata_attachment_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'hr_biodata_attachment_id_hr_biodata_foreign',
                        'columns' => ['id_hr_biodata'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'hr_biodata',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'cascade',
                    ],
                    [
                        'name' => 'hr_biodata_attachment_id_file_foreign',
                        'columns' => ['id_file'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'file',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'set null',
                    ],
                ],
            ],
            'm_ref_data', 'hr_jenis', 'file' => [
                'table' => $table,
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama', 'type_name' => 'varchar', 'type' => 'character varying(255)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => $table.'_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
            default => throw new \RuntimeException('Unknown table ['.$table.']'),
        };
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['public.hr_biodata', 'public.hr_biodata_attachment', 'public.m_ref_data', 'public.hr_jenis', 'public.file'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return in_array($this->normalizeTable($table), ['hr_biodata', 'hr_biodata_attachment', 'm_ref_data', 'hr_jenis', 'file'], true);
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

final class ConsoleMissingRootTableSchemaInspectorV4 implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        throw new \RuntimeException('inspectTable should not be called when the root table is missing.');
    }

    public function getTableListing(?string $connection = null): array
    {
        return [];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return false;
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        return false;
    }
}
