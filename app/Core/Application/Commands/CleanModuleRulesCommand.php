<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\Patching\ModuleRequestRuleCleaner;
use Illuminate\Console\Command;
use RuntimeException;

final class CleanModuleRulesCommand extends Command
{
    protected $signature = 'core:module:cleanrules
        {module : Nama modul target}
        {--dry-run : Tampilkan file yang akan dibersihkan tanpa menulis perubahan}';

    protected $description = 'Ubah empat rule prohibited scaffold v4 menjadi comment pada FormRequest Store dan Update dalam satu modul.';

    public function __construct(
        private readonly ModuleRequestRuleCleaner $cleaner,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $result = $this->cleaner->cleanModule(
                module: (string) $this->argument('module'),
                dryRun: (bool) $this->option('dry-run'),
            );
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Module request rule clean completed.');
        $this->line(sprintf(' - written: %d', count($result->written)));
        $this->line(sprintf(' - planned: %d', count($result->planned)));
        $this->line(sprintf(' - skipped: %d', count($result->skipped)));

        foreach (array_slice($result->written, 0, 20) as $path) {
            $this->line('   [written] '.$path);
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
