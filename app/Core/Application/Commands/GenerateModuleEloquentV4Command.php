<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\Scaffolding\CrudScaffoldV3Options;
use App\Core\Application\Support\Scaffolding\InteractiveRecursiveDependencyResolver;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV4Generator;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use RuntimeException;

final class GenerateModuleEloquentV4Command extends Command
{
    protected $signature = 'core:module:eloquentv4
        {module : Nama modul, mis. IAM atau Akademik}
        {--tabel=* : Satu atau lebih tabel sumber, bisa diulang atau dipisahkan koma}
        {--table=* : Alias dari --tabel}
        {--folder= : Folder namespace/path untuk model, mis. Referensi atau Wilayah/Sub}
        {--interactive=0 : 1 untuk mengaktifkan prompt dependency bila console interactive, 0 untuk tanpa prompt}
        {--connection= : Nama koneksi database untuk introspeksi schema}
        {--force : Timpa file model yang sudah ada}
        {--dry-run : Tampilkan target model tanpa menulis file}';

    protected $description = 'Generate Eloquent model v4 dengan auto-resolve dependency relasi yang belum punya model.';

    public function __construct(
        private readonly ModuleCrudScaffoldV4Generator $generator,
        private readonly InteractiveRecursiveDependencyResolver $dependencyResolver,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $tables = $this->parseTables();
            $folder = $this->parseFolderOption((string) ($this->option('folder') ?? ''));
            $interactiveOption = trim((string) ($this->option('interactive') ?? '0'));

            if ($tables === []) {
                $this->error('Option --tabel wajib diisi minimal satu tabel.');

                return self::FAILURE;
            }

            if ($folder === null) {
                $this->error('Option --folder hanya boleh berisi segmen folder yang dipisahkan slash, mis. Referensi atau Wilayah/Sub.');

                return self::FAILURE;
            }

            if (! in_array($interactiveOption, ['0', '1'], true)) {
                $this->error('Option --interactive harus bernilai 1 atau 0.');

                return self::FAILURE;
            }

            $effectiveInteractive = $interactiveOption === '1' ? $this->input->isInteractive() : false;
            $options = new CrudScaffoldV3Options(
                module: (string) $this->argument('module'),
                tables: $tables,
                folder: $folder,
                force: (bool) $this->option('force'),
                dryRun: (bool) $this->option('dry-run'),
                connection: $this->option('connection') !== null ? trim((string) $this->option('connection')) : null,
                tolerateMissingRelatedModels: ! $effectiveInteractive,
                dependencyGenerationMode: ! $effectiveInteractive ? 'root' : null,
                allowNonInteractiveMissingDependencies: ! $effectiveInteractive,
            );

            $result = $this->dependencyResolver->resolveEloquent($this, $this->generator, $options, $effectiveInteractive);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Eloquent v4 generation completed.');
        $this->line(sprintf(' - written: %d', count($result->written)));
        $this->line(sprintf(' - updated: %d', count($result->updated)));
        $this->line(sprintf(' - skipped: %d', count($result->skipped)));
        $this->line(sprintf(' - planned: %d', count($result->planned)));

        foreach (array_slice($result->written, 0, 20) as $path) {
            $this->line('   [written] '.$path);
        }

        foreach (array_slice($result->updated, 0, 20) as $path) {
            $this->line('   [updated] '.$path);
        }

        foreach (array_slice($result->planned, 0, 20) as $path) {
            $this->line('   [planned] '.$path);
        }

        if ($result->failedDependencies !== []) {
            $this->warn('Failed dependencies:');

            foreach ($result->uniqueFailedDependencyTables() as $table) {
                $this->line(sprintf('   [failed-dependency] %s', $table));
            }
        }

        return self::SUCCESS;
    }

    /**
     * @return array<int, string>
     */
    private function parseTables(): array
    {
        $raw = array_merge((array) $this->option('tabel'), (array) $this->option('table'));
        $tables = [];

        foreach ($raw as $value) {
            foreach (explode(',', trim((string) $value)) as $item) {
                $item = trim($item);

                if ($item !== '') {
                    $tables[] = $item;
                }
            }
        }

        return array_values(array_unique($tables));
    }

    private function parseFolderOption(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        $segments = preg_split('#/+?#', str_replace('\\', '/', $value)) ?: [];
        $normalized = [];

        foreach ($segments as $segment) {
            $segment = trim($segment);

            if ($segment === '') {
                return null;
            }

            $slug = Str::kebab($segment);

            if ($slug === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
                return null;
            }

            $normalized[] = Str::studly($slug);
        }

        return implode('/', $normalized);
    }
}
