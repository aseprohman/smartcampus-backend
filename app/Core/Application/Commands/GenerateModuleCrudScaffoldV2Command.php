<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\Scaffolding\CrudScaffoldV2Options;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV2Generator;
use Illuminate\Console\Command;
use RuntimeException;

final class GenerateModuleCrudScaffoldV2Command extends Command
{
    protected $signature = 'core:module:scaffold-v2
        {module : Nama modul, mis. IAM atau Akademik}
        {tables* : Satu atau lebih tabel sumber}
        {--mode=auto : auto, incremental, atau create-new}
        {--validation=on : on atau off}
        {--bulk=1 : 1 untuk scaffold bulk insert/update, 0 untuk tanpa bulk}
        {--subresource=0 : 1 untuk generate route/resource child di bawah parent resource}
        {--parent= : Override parent table atau foreign key untuk mode subresource}
        {--connection= : Nama koneksi database untuk introspeksi schema}
        {--force : Timpa file scaffold yang sudah ada}
        {--dry-run : Tampilkan target scaffold tanpa menulis file}';

    protected $description = 'Generate scaffold modul + CRUD v2 berbasis schema tabel dengan dukungan pola subresource.';

    public function __construct(
        private readonly ModuleCrudScaffoldV2Generator $generator,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $validationOption = strtolower(trim((string) $this->option('validation')));
            $modeOption = strtolower(trim((string) $this->option('mode')));
            $bulkOption = trim((string) $this->option('bulk'));
            $subresourceOption = trim((string) $this->option('subresource'));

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

            if (! in_array($subresourceOption, ['0', '1'], true)) {
                $this->error('Option --subresource harus bernilai 1 atau 0.');

                return self::FAILURE;
            }

            $options = new CrudScaffoldV2Options(
                module: (string) $this->argument('module'),
                tables: array_values(array_filter(array_map(static fn (mixed $table): string => trim((string) $table), (array) $this->argument('tables')))),
                mode: $modeOption,
                validationEnabled: $validationOption === 'on',
                bulkEnabled: $bulkOption === '1',
                subresourceEnabled: $subresourceOption === '1',
                parent: $this->option('parent') !== null ? trim((string) $this->option('parent')) : null,
                force: (bool) $this->option('force'),
                dryRun: (bool) $this->option('dry-run'),
                connection: $this->option('connection') !== null ? trim((string) $this->option('connection')) : null,
            );

            $result = $this->generator->generate($options);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Scaffold v2 generation completed.');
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
}
