<?php

namespace App\Core\Application\Support\Scaffolding;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

final readonly class ModuleMigrationV4Generator
{
    public function __construct(
        private ExistingModuleEloquentModelScanner $models,
        private SchemaInspectorInterface $schemas,
        private DatabaseRelationDefinitionInspector $relations,
        private ModuleCrudScaffoldV4Generator $scaffold,
        private Filesystem $files,
        private ?string $basePath = null,
    ) {}

    public function generate(ModuleMigrationV4Options $options): ModuleMigrationV4Result
    {
        $module = Str::studly(trim($options->module));
        $schema = trim($options->schema);

        if ($module === '') {
            throw new RuntimeException('Module name is required.');
        }
        if ($schema === '' || preg_match('/^[A-Za-z_][A-Za-z0-9_$]*$/', $schema) !== 1) {
            throw new RuntimeException('Nama schema PostgreSQL tidak valid.');
        }

        $models = $this->models->scan($module);
        if ($models === []) {
            throw new RuntimeException(sprintf('Tidak ada model Eloquent bertabel pada modul [%s].', $module));
        }

        $objects = [];
        foreach ($models as $model) {
            $type = $this->relations->relationType($model['table'], $schema, $options->connection);
            if ($type === null) {
                throw new RuntimeException(sprintf(
                    'Sumber model [%s] dengan tabel/view [%s.%s] tidak ditemukan di database aktif.',
                    $model['class'],
                    $schema,
                    $model['table'],
                ));
            }
            $objects[] = [...$model, 'type' => $type];
        }

        $objects = $this->sortByDependencies($objects, $options->connection);
        $result = new ModuleMigrationV4Result;
        $clock = Carbon::now()->startOfSecond();

        foreach ($objects as $offset => $object) {
            $type = $object['type'];
            $table = $object['table'];
            $content = $type === 'table'
                ? $this->scaffold->renderTableMigration($table, $options->connection)
                : $this->renderViewMigration(
                    $schema,
                    $table,
                    $type === 'materialized_view',
                    $this->relations->viewDefinition($table, $schema, $options->connection),
                );

            $this->incrementType($result, $type);
            $path = $this->resolvePath($module, $object, $type, $clock->copy()->addSeconds($offset));
            $this->write($path, $content, $options, $result);
        }

        return $result;
    }

    /** @param list<array{table:string,folder:?string,path:string,class:string,type:string}> $objects */
    private function sortByDependencies(array $objects, ?string $connection): array
    {
        $tables = [];
        $nonTables = [];
        foreach ($objects as $object) {
            if ($object['type'] === 'table') {
                $tables[] = $object;
            } else {
                $nonTables[] = $object;
            }
        }

        $known = array_fill_keys(array_column($tables, 'table'), true);
        $dependencies = [];
        foreach ($tables as $object) {
            $schema = $this->schemas->inspectTable($object['table'], $connection);
            $dependencies[$object['table']] = array_values(array_unique(array_filter(array_map(
                fn (array $foreignKey): string => $this->normalizeRelation((string) ($foreignKey['foreign_table'] ?? '')),
                $schema['foreign_keys'],
            ), static fn (string $foreignTable): bool => isset($known[$foreignTable]) && $foreignTable !== $object['table'])));
        }

        $ordered = [];
        $remaining = array_column($tables, null, 'table');
        while ($remaining !== []) {
            $ready = array_filter($remaining, static fn (array $object): bool => array_diff($dependencies[$object['table']] ?? [], array_column($ordered, 'table')) === []);
            if ($ready === []) {
                ksort($remaining);
                $ordered = [...$ordered, ...array_values($remaining)];
                break;
            }
            ksort($ready);
            foreach ($ready as $table => $object) {
                $ordered[] = $object;
                unset($remaining[$table]);
            }
        }

        usort($nonTables, static fn (array $left, array $right): int => strcmp($left['table'], $right['table']));

        return [...$ordered, ...$nonTables];
    }

    /** @param array{table:string,folder:?string,path:string,class:string,type:string} $object */
    private function resolvePath(string $module, array $object, string $type, Carbon $timestamp): string
    {
        $directory = $this->modulePath($module).'/Infrastructure/Migrations';
        if ($object['folder'] !== null && trim($object['folder']) !== '') {
            $directory .= '/'.trim($object['folder'], '/');
        }

        $suffix = $type === 'table' ? '_table.php' : ($type === 'materialized_view' ? '_materialized_view.php' : '_view.php');
        $pattern = $directory.'/*_create_'.$object['table'].$suffix;
        $existing = glob($pattern) ?: [];
        if ($existing !== []) {
            sort($existing);

            return $existing[0];
        }

        return $directory.'/'.$timestamp->format('Y_m_d_His').'_create_'.$object['table'].$suffix;
    }

    private function renderViewMigration(string $schema, string $view, bool $materialized, string $definition): string
    {
        $qualified = $this->quoteIdentifier($schema).'.'.$this->quoteIdentifier($view);
        $create = $materialized ? 'CREATE MATERIALIZED VIEW' : 'CREATE OR REPLACE VIEW';
        $drop = $materialized ? 'DROP MATERIALIZED VIEW IF EXISTS' : 'DROP VIEW IF EXISTS';

        return <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
{$create} {$qualified} AS
{$definition};
SQL);
    }

    public function down(): void
    {
        DB::statement('{$drop} {$qualified}');
    }
};
PHP;
    }

    private function write(string $path, string $content, ModuleMigrationV4Options $options, ModuleMigrationV4Result $result): void
    {
        if ($options->dryRun) {
            $result->planned[] = $path;

            return;
        }

        $exists = $this->files->exists($path);
        if ($exists && ! $options->force) {
            $result->skipped[] = $path;

            return;
        }
        $this->files->ensureDirectoryExists(dirname($path));
        $this->files->put($path, rtrim($content).PHP_EOL);
        if ($exists) {
            $result->updated[] = $path;
        } else {
            $result->written[] = $path;
        }
    }

    private function incrementType(ModuleMigrationV4Result $result, string $type): void
    {
        match ($type) {
            'table' => $result->tables++,
            'view' => $result->views++,
            'materialized_view' => $result->materializedViews++,
            default => null,
        };
    }

    private function normalizeRelation(string $relation): string
    {
        return str_contains($relation, '.') ? (string) Str::afterLast($relation, '.') : $relation;
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '"'.str_replace('"', '""', $identifier).'"';
    }

    private function modulePath(string $module): string
    {
        return rtrim($this->basePath ?? base_path(), DIRECTORY_SEPARATOR).'/app/Modules/'.$module;
    }
}
