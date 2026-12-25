<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\Programmability\DatabaseObjectMigrationGenerator;
use Illuminate\Console\Command;
use RuntimeException;

final class GenerateModuleDatabaseObjectMigrationsCommand extends Command
{
    protected $signature = 'core:module:db-objects:migrate
        {module : Nama modul, mis. Keuangan atau IAM}
        {--folder= : Folder namespace/path target seperti pada scaffold v3}
        {--from-list= : Path txt/json atau direktori manifest hasil command list}
        {--numbers= : Daftar nomor object, mis. 1,2,5-8}
        {--connection= : Nama koneksi untuk validasi ringan bila diperlukan}
        {--schema=public : Nama schema PostgreSQL}
        {--force : Timpa file migration yang sudah ada}
        {--dry-run : Tampilkan target file migration tanpa menulis file}';

    protected $description = 'Buat migration function, procedure, dan trigger berdasarkan nomor dari manifest daftar object database.';

    public function __construct(
        private readonly DatabaseObjectMigrationGenerator $generator,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $numbers = trim((string) ($this->option('numbers') ?? ''));

            if ($numbers === '') {
                $this->error('Option --numbers wajib diisi.');

                return self::FAILURE;
            }

            $result = $this->generator->generate(
                module: (string) $this->argument('module'),
                folder: $this->option('folder') !== null ? (string) $this->option('folder') : null,
                numbers: $numbers,
                fromList: $this->option('from-list') !== null ? trim((string) $this->option('from-list')) : null,
                schema: trim((string) $this->option('schema')),
                force: (bool) $this->option('force'),
                dryRun: (bool) $this->option('dry-run'),
            );
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Database object migration generation completed.');
        $this->line(sprintf(' - selected: %s', implode(', ', $result->selectedNumbers)));
        $this->line(sprintf(
            ' - auto included: %s',
            $result->autoIncludedNumbers === [] ? '-' : implode(', ', $result->autoIncludedNumbers)
        ));
        $this->line(sprintf(
            ' - files: %d',
            count((bool) $this->option('dry-run') ? $result->plannedPaths : $result->writtenPaths)
        ));

        foreach ($result->plannedPaths as $path) {
            $this->line(sprintf('   [%s] %s', $this->option('dry-run') ? 'planned' : 'written', $path));
        }

        return self::SUCCESS;
    }
}
