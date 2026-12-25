<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\Scaffolding\ModuleMigrationV4Generator;
use App\Core\Application\Support\Scaffolding\ModuleMigrationV4Options;
use Illuminate\Console\Command;
use RuntimeException;

final class GenerateModuleMigrationV4Command extends Command
{
    protected $signature = 'core:module:migrationv4
        {module : Nama modul, mis. LMS atau Akademik}
        {--connection= : Nama koneksi database untuk introspeksi schema}
        {--schema=public : Nama schema PostgreSQL}
        {--force : Timpa migration object yang sudah ada}
        {--dry-run : Tampilkan migration yang akan dibuat tanpa menulis file}';

    protected $description = 'Generate migration scaffoldv4 untuk seluruh tabel, view, dan materialized view yang memiliki model Eloquent di modul.';

    public function __construct(private readonly ModuleMigrationV4Generator $generator)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $result = $this->generator->generate(new ModuleMigrationV4Options(
                module: (string) $this->argument('module'),
                connection: $this->option('connection') !== null ? trim((string) $this->option('connection')) : null,
                schema: trim((string) $this->option('schema')),
                force: (bool) $this->option('force'),
                dryRun: (bool) $this->option('dry-run'),
            ));
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Migration v4 generation completed.');
        $this->line(sprintf(' - tables: %d', $result->tables));
        $this->line(sprintf(' - views: %d', $result->views));
        $this->line(sprintf(' - materialized views: %d', $result->materializedViews));
        $this->line(sprintf(' - written: %d', count($result->written)));
        $this->line(sprintf(' - updated: %d', count($result->updated)));
        $this->line(sprintf(' - skipped: %d', count($result->skipped)));
        $this->line(sprintf(' - planned: %d', count($result->planned)));

        foreach (array_slice([...$result->written, ...$result->updated, ...$result->planned], 0, 50) as $path) {
            $this->line('   '.($this->option('dry-run') ? '[planned] ' : '[generated] ').$path);
        }

        return self::SUCCESS;
    }
}
