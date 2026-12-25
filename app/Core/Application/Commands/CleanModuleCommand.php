<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\Scaffolding\CrudScaffoldFreshResetOptions;
use App\Core\Application\Support\Scaffolding\ModuleDirectoryCleaner;
use Illuminate\Console\Command;
use RuntimeException;

final class CleanModuleCommand extends Command
{
    protected $signature = 'core:module:clean
        {module : Nama modul yang akan dibersihkan}
        {--force : Eksekusi penghapusan modul target}
        {--dry-run : Tampilkan rencana backup ZIP dan penghapusan tanpa menulis perubahan}';

    protected $description = 'Backup ZIP lalu hapus satu modul target beserta provider registrasinya dari bootstrap/providers.php.';

    public function __construct(
        private readonly ModuleDirectoryCleaner $cleaner,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $result = $this->cleaner->clean(
                (string) $this->argument('module'),
                new CrudScaffoldFreshResetOptions(
                    dryRun: (bool) $this->option('dry-run'),
                    force: (bool) $this->option('force'),
                )
            );
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Module clean completed.');
        $this->line(' - backup zip: '.($result->backupZipPath ?? '-'));
        $this->line(sprintf(' - deleted modules: %d', count($result->deletedModules)));
        $this->line(sprintf(' - deleted paths: %d', count($result->deleted)));
        $this->line(sprintf(' - updated files: %d', count($result->updated)));
        $this->line(sprintf(' - skipped: %d', count($result->skipped)));
        $this->line(sprintf(' - planned: %d', count($result->planned)));

        foreach (array_slice($result->plannedModules, 0, 20) as $module) {
            $this->line('   [module] '.$module);
        }

        foreach (array_slice($result->deleted, 0, 20) as $path) {
            $this->line('   [deleted] '.$path);
        }

        foreach (array_slice($result->updated, 0, 20) as $path) {
            $this->line('   [updated] '.$path);
        }

        foreach (array_slice($result->planned, 0, 20) as $path) {
            $this->line('   [planned] '.$path);
        }

        foreach (array_slice($result->skipped, 0, 20) as $path) {
            $this->line('   [skipped] '.$path);
        }

        return self::SUCCESS;
    }
}
