<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\Scaffolding\CrudScaffoldV3Options;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV3Generator;
use Illuminate\Console\Command;
use RuntimeException;

final class GenerateModuleCrudScaffoldV3Command extends Command
{
    protected $signature = 'core:module:scaffoldv3
        {module : Nama modul, mis. IAM atau Akademik}
        {--table=* : Satu atau lebih tabel sumber}
        {--route= : Nama route file/prefix setelah modul, mis. krs-mahasiswa}
        {--folder= : Folder namespace/path untuk artefak scaffold, mis. Wilayah atau Beasiswa/Rekap}
        {--mode=auto : auto, incremental, atau create-new}
        {--validation=on : on atau off}
        {--bulk=1 : 1 untuk scaffold bulk insert/update, 0 untuk tanpa bulk}
        {--parent= : Override parent table atau foreign key untuk mode subresource}
        {--action= : Daftar action CRUD standar, mis. show,index. Default semua action standar}
        {--status= : Daftar nilai status enum yang akan dibuatkan action, mis. draft,approve}
        {--connection= : Nama koneksi database untuk introspeksi schema}
        {--force : Timpa file scaffold yang sudah ada}
        {--dry-run : Tampilkan target scaffold tanpa menulis file}';

    protected $description = 'Generate CRUD scaffold v3 berbasis schema dengan route custom, action custom, dan status action.';

    public function __construct(
        private readonly ModuleCrudScaffoldV3Generator $generator,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $validationOption = strtolower(trim((string) $this->option('validation')));
            $modeOption = strtolower(trim((string) $this->option('mode')));
            $bulkOption = trim((string) $this->option('bulk'));
            $tables = array_values(array_filter(array_map(
                static fn (mixed $table): string => trim((string) $table),
                (array) $this->option('table')
            )));
            $actions = $this->parseCsvOption((string) ($this->option('action') ?? ''), ['index', 'show', 'store', 'update', 'destroy']);
            $statuses = $this->parseSlugCsvOption((string) ($this->option('status') ?? ''));
            $folder = $this->parseFolderOption((string) ($this->option('folder') ?? ''));

            if (! in_array($validationOption, ['on', 'off'], true)) {
                $this->error('Option --validation harus bernilai on atau off.');

                return self::FAILURE;
            }

            if (! in_array($modeOption, ['auto', 'incremental', 'create-new'], true)) {
                $this->error('Option --mode harus bernilai auto, incremental, atau create-new.');

                return self::FAILURE;
            }

            if (! in_array($bulkOption, ['0', '1'], true)) {
                $this->error('Option --bulk harus bernilai 1 atau 0.');

                return self::FAILURE;
            }

            if ($tables === []) {
                $this->error('Option --table wajib diisi minimal satu tabel.');

                return self::FAILURE;
            }

            if ($actions === null) {
                $this->error('Option --action hanya boleh berisi index, show, store, update, destroy.');

                return self::FAILURE;
            }

            if ($statuses === null) {
                $this->error('Option --status hanya boleh berisi slug status yang dipisahkan koma, mis. draft,approve.');

                return self::FAILURE;
            }

            if ($folder === null) {
                $this->error('Option --folder hanya boleh berisi segmen folder yang dipisahkan slash, mis. Wilayah atau Beasiswa/Rekap.');

                return self::FAILURE;
            }

            $options = new CrudScaffoldV3Options(
                module: (string) $this->argument('module'),
                tables: $tables,
                mode: $modeOption,
                validationEnabled: $validationOption === 'on',
                bulkEnabled: $bulkOption === '1',
                parent: $this->option('parent') !== null ? trim((string) $this->option('parent')) : null,
                route: $this->option('route') !== null ? trim((string) $this->option('route')) : null,
                folder: $folder,
                actions: $actions,
                statuses: $statuses,
                force: (bool) $this->option('force'),
                dryRun: (bool) $this->option('dry-run'),
                connection: $this->option('connection') !== null ? trim((string) $this->option('connection')) : null,
            );

            $result = $this->generator->generate($options);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Scaffold v3 generation completed.');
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
     * @param array<int, string> $allowed
     * @return array<int, string>|null
     */
    private function parseCsvOption(string $value, array $allowed): ?array
    {
        $value = trim($value);

        if ($value === '') {
            return $allowed;
        }

        $items = array_values(array_unique(array_filter(array_map(
            static fn (string $item): string => strtolower(trim($item)),
            explode(',', $value)
        ))));

        foreach ($items as $item) {
            if (! in_array($item, $allowed, true)) {
                return null;
            }
        }

        return $items;
    }

    /**
     * @return array<int, string>|null
     */
    private function parseSlugCsvOption(string $value): ?array
    {
        $value = trim($value);

        if ($value === '') {
            return [];
        }

        $items = array_values(array_unique(array_filter(array_map(
            static fn (string $item): string => strtolower(trim($item)),
            explode(',', $value)
        ))));

        foreach ($items as $item) {
            if ($item === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $item) !== 1) {
                return null;
            }
        }

        return $items;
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

            $slug = \Illuminate\Support\Str::kebab($segment);

            if ($slug === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
                return null;
            }

            $normalized[] = \Illuminate\Support\Str::studly($slug);
        }

        return implode('/', $normalized);
    }
}
