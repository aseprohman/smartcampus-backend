<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\Scaffolding\CrudScaffoldResult;
use App\Core\Application\Support\Scaffolding\CrudScaffoldV3Options;
use App\Core\Application\Support\Scaffolding\ExistingModuleEloquentModelScanner;
use App\Core\Application\Support\Scaffolding\InteractiveRecursiveDependencyResolver;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV4Generator;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV4MetadataFactory;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use RuntimeException;

final class RegenerateModuleEloquentV4Command extends Command
{
    protected $signature = 'core:module:eloquent:regenerate
        {module : Nama modul, mis. Master atau HR}
        {--connection= : Nama koneksi database untuk introspeksi schema}
        {--dry-run : Tampilkan target regenerate tanpa menulis file}';

    protected $description = 'Regenerate seluruh model Eloquent existing dalam satu modul memakai kontrak generator v4 non-interactive.';

    public function __construct(
        private readonly ExistingModuleEloquentModelScanner $scanner,
        private readonly ModuleCrudScaffoldV4Generator $generator,
        private readonly InteractiveRecursiveDependencyResolver $dependencyResolver,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $module = Str::studly((string) $this->argument('module'));
            $models = $this->scanner->scan($module);

            if ($models === []) {
                throw new RuntimeException(sprintf(
                    'Tidak ada model Eloquent dengan properti $table eksplisit di modul [%s].',
                    $module,
                ));
            }

            $batches = $this->groupByFolder($models);
            $aggregate = new CrudScaffoldResult();

            foreach ($batches as $folder => $tables) {
                $result = $this->dependencyResolver->resolveEloquent(
                    $this,
                    $this->generator,
                    new CrudScaffoldV3Options(
                        module: $module,
                        tables: $tables,
                        folder: $folder !== '' ? $folder : ModuleCrudScaffoldV4MetadataFactory::ROOT_FOLDER_SENTINEL,
                        force: true,
                        dryRun: (bool) $this->option('dry-run'),
                        connection: $this->option('connection') !== null ? trim((string) $this->option('connection')) : null,
                        tolerateMissingRelatedModels: true,
                        dependencyGenerationMode: 'root',
                        allowNonInteractiveMissingDependencies: true,
                    ),
                    false,
                );

                $aggregate = $this->mergeResults($aggregate, $result);
            }
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $uniqueTables = array_values(array_unique(array_map(static fn (array $model): string => $model['table'], $models)));

        $this->info('Eloquent v4 regeneration completed.');
        $this->line(sprintf(' - detected models: %d', count($models)));
        $this->line(sprintf(' - unique tables: %d', count($uniqueTables)));
        $this->line(sprintf(' - folder batches: %d', count($batches)));
        $this->line(sprintf(' - written: %d', count($aggregate->written)));
        $this->line(sprintf(' - updated: %d', count($aggregate->updated)));
        $this->line(sprintf(' - skipped: %d', count($aggregate->skipped)));
        $this->line(sprintf(' - planned: %d', count($aggregate->planned)));

        foreach (array_slice($aggregate->written, 0, 20) as $path) {
            $this->line('   [written] '.$path);
        }

        foreach (array_slice($aggregate->updated, 0, 20) as $path) {
            $this->line('   [updated] '.$path);
        }

        foreach (array_slice($aggregate->planned, 0, 20) as $path) {
            $this->line('   [planned] '.$path);
        }

        if ($aggregate->failedDependencies !== []) {
            $this->warn('Failed dependencies:');

            foreach ($aggregate->uniqueFailedDependencyTables() as $table) {
                $this->line(sprintf('   [failed-dependency] %s', $table));
            }
        }

        return self::SUCCESS;
    }

    /**
     * @param array<int, array{table:string,folder:?string,path:string,class:string}> $models
     * @return array<string, array<int, string>>
     */
    private function groupByFolder(array $models): array
    {
        $grouped = [];

        foreach ($models as $model) {
            $folder = (string) ($model['folder'] ?? '');
            $grouped[$folder][] = $model['table'];
        }

        ksort($grouped);

        foreach ($grouped as &$tables) {
            $tables = array_values(array_unique($tables));
            sort($tables);
        }

        unset($tables);

        return $grouped;
    }

    private function mergeResults(CrudScaffoldResult $aggregate, CrudScaffoldResult $result): CrudScaffoldResult
    {
        foreach ($result->written as $path) {
            $aggregate->addWritten($path);
        }

        foreach ($result->updated as $path) {
            $aggregate->addUpdated($path);
        }

        foreach ($result->skipped as $path) {
            $aggregate->addSkipped($path);
        }

        foreach ($result->planned as $path) {
            $aggregate->addPlanned($path);
        }

        foreach ($result->failedDependencies as $dependency) {
            $aggregate->addFailedDependency(
                (string) ($dependency['source_table'] ?? ''),
                (string) ($dependency['relation_name'] ?? ''),
                (string) ($dependency['foreign_table'] ?? ''),
                (string) ($dependency['generation_mode'] ?? 'root'),
            );
        }

        return $aggregate;
    }
}
