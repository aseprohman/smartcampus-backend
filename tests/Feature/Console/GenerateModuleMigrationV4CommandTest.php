<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\Scaffolding\DatabaseRelationDefinitionInspector;
use App\Core\Application\Support\Scaffolding\ExistingModuleEloquentModelScanner;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV4Generator;
use App\Core\Application\Support\Scaffolding\ModuleMigrationV4Generator;
use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

final class GenerateModuleMigrationV4CommandTest extends TestCase
{
    private ?string $workspace = null;

    protected function tearDown(): void
    {
        if ($this->workspace !== null) {
            (new Filesystem)->deleteDirectory($this->workspace);
        }

        parent::tearDown();
    }

    public function test_command_detects_module_table_and_view_models_and_generates_scaffoldv4_migrations(): void
    {
        $files = new Filesystem;
        $this->workspace = sys_get_temp_dir().'/migration-v4-'.bin2hex(random_bytes(6));
        $eloquent = $this->workspace.'/app/Modules/Demo/Infrastructure/Eloquent';
        $files->ensureDirectoryExists($eloquent.'/Report');
        $files->put($eloquent.'/Widget.php', $this->model('Widget', 'demo_widget'));
        $files->put($eloquent.'/Report/WidgetSummary.php', $this->model('WidgetSummary', 'vw_demo_widget_summary'));

        $schema = $this->schemaInspector();
        $relations = new class extends DatabaseRelationDefinitionInspector
        {
            public function relationType(string $relation, string $schema = 'public', ?string $connection = null): ?string
            {
                return match ($relation) {
                    'demo_widget' => 'table',
                    'vw_demo_widget_summary' => 'view',
                    default => null,
                };
            }

            public function viewDefinition(string $view, string $schema = 'public', ?string $connection = null): string
            {
                return 'SELECT id, name FROM demo_widget';
            }
        };
        $scaffold = new ModuleCrudScaffoldV4Generator($schema, $files, $this->workspace);
        $generator = new ModuleMigrationV4Generator(
            new ExistingModuleEloquentModelScanner($files, $this->workspace),
            $schema,
            $relations,
            $scaffold,
            $files,
            $this->workspace,
        );
        $this->app->bind(ModuleMigrationV4Generator::class, static fn (): ModuleMigrationV4Generator => $generator);

        $this->artisan('core:module:migrationv4', ['module' => 'Demo', '--dry-run' => true])
            ->expectsOutputToContain(' - tables: 1')
            ->expectsOutputToContain(' - views: 1')
            ->expectsOutputToContain(' - planned: 2')
            ->assertExitCode(0);

        $this->artisan('core:module:migrationv4', ['module' => 'Demo'])
            ->expectsOutputToContain(' - written: 2')
            ->assertExitCode(0);

        $tableMigration = $files->glob($this->workspace.'/app/Modules/Demo/Infrastructure/Migrations/*_create_demo_widget_table.php');
        $viewMigration = $files->glob($this->workspace.'/app/Modules/Demo/Infrastructure/Migrations/Report/*_create_vw_demo_widget_summary_view.php');
        self::assertCount(1, $tableMigration);
        self::assertCount(1, $viewMigration);
        self::assertStringContainsString("Schema::create('demo_widget'", $files->get($tableMigration[0]));
        self::assertStringContainsString('CREATE OR REPLACE VIEW "public"."vw_demo_widget_summary" AS', $files->get($viewMigration[0]));
        self::assertStringContainsString('SELECT id, name FROM demo_widget;', $files->get($viewMigration[0]));

        $this->artisan('core:module:migrationv4', ['module' => 'Demo'])
            ->expectsOutputToContain(' - skipped: 2')
            ->assertExitCode(0);
        $this->artisan('core:module:migrationv4', ['module' => 'Demo', '--force' => true])
            ->expectsOutputToContain(' - updated: 2')
            ->assertExitCode(0);
    }

    private function schemaInspector(): SchemaInspectorInterface
    {
        return new class implements SchemaInspectorInterface
        {
            public function inspectTable(string $table, ?string $connection = null): array
            {
                return [
                    'table' => $table,
                    'columns' => [
                        ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                        ['name' => 'name', 'type_name' => 'varchar', 'type' => 'varchar(100)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ],
                    'indexes' => [['name' => 'demo_widget_pkey', 'columns' => ['id'], 'primary' => true, 'unique' => true]],
                    'foreign_keys' => [],
                ];
            }

            public function getTableListing(?string $connection = null): array
            {
                return ['demo_widget'];
            }

            public function hasTable(string $table, ?string $connection = null): bool
            {
                return $table === 'demo_widget';
            }

            public function hasColumn(string $table, string $column, ?string $connection = null): bool
            {
                return in_array($column, ['id', 'name'], true);
            }
        };
    }

    private function model(string $class, string $table): string
    {
        return <<<PHP
<?php

namespace App\Modules\Demo\Infrastructure\Eloquent;

use Illuminate\Database\Eloquent\Model;

class {$class} extends Model
{
    protected \$table = '{$table}';
}
PHP;
    }
}
