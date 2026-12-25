<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\Scaffolding\CrudScaffoldV3Options;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV3Generator;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use RuntimeException;

final class GenerateModuleEloquentCommand extends Command
{
    protected $signature = 'core:module:eloquent
        {module : Nama modul, mis. IAM atau Akademik}
        {--tabel=* : Satu atau lebih tabel sumber, bisa diulang atau dipisahkan koma}
        {--table=* : Alias dari --tabel}
        {--folder= : Folder namespace/path untuk model, mis. Referensi atau Wilayah/Sub}
        {--connection= : Nama koneksi database untuk introspeksi schema}
        {--force : Timpa file model yang sudah ada}
        {--dry-run : Tampilkan target model tanpa menulis file}';

    protected $description = 'Generate Eloquent model saja berbasis metadata scaffold v3.';

    public function __construct(
        private readonly ModuleCrudScaffoldV3Generator $generator,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $tables = $this->parseTables();
            $folder = $this->parseFolderOption((string) ($this->option('folder') ?? ''));

            if ($tables === []) {
                $this->error('Option --tabel wajib diisi minimal satu tabel.');

                return self::FAILURE;
            }

            if ($folder === null) {
                $this->error('Option --folder hanya boleh berisi segmen folder yang dipisahkan slash, mis. Referensi atau Wilayah/Sub.');

                return self::FAILURE;
            }

            $result = $this->generator->generateEloquentOnly(new CrudScaffoldV3Options(
                module: (string) $this->argument('module'),
                tables: $tables,
                folder: $folder,
                force: (bool) $this->option('force'),
                dryRun: (bool) $this->option('dry-run'),
                connection: $this->option('connection') !== null ? trim((string) $this->option('connection')) : null,
            ));
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Eloquent generation completed.');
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
