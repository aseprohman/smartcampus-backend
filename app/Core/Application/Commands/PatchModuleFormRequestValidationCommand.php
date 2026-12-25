<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\Patching\ModuleFormRequestValidationPatcher;
use Illuminate\Console\Command;
use RuntimeException;

final class PatchModuleFormRequestValidationCommand extends Command
{
    protected $signature = 'core:request:patch-required
        {module : Nama modul target, mis. Keuangan}
        {--connection= : Nama koneksi database untuk introspeksi schema}
        {--dry-run : Tampilkan file yang akan dipatch tanpa menulis perubahan}';

    protected $description = 'Patch validasi FormRequest dalam satu modul berdasarkan nullable schema tabel untuk Store, Update, dan BulkUpsert request.';

    public function __construct(
        private readonly ModuleFormRequestValidationPatcher $patcher,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $result = $this->patcher->patchModule(
                module: (string) $this->argument('module'),
                dryRun: (bool) $this->option('dry-run'),
                connection: $this->option('connection') !== null ? trim((string) $this->option('connection')) : null,
            );
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Form request validation patch completed.');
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
