<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\Patching\EloquentLabelPatchService;
use Illuminate\Console\Command;
use RuntimeException;

final class AddLabelToEloquentCommand extends Command
{
    protected $signature = 'core:module:addlabel
        {--tabel= : Nama tabel target, mis. m_perguruan_tinggi}
        {--field= : Daftar field label dipisahkan tanda minus, mis. kode-nama_pt}
        {--dry-run : Tampilkan file yang akan dipatch tanpa menulis perubahan}';

    protected $description = 'Tambahkan accessor label dan append label pada model Eloquent beserta resource pasangannya.';

    public function __construct(
        private readonly EloquentLabelPatchService $patcher,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $result = $this->patcher->patch(
                table: $this->readRequiredOption('tabel'),
                fieldExpression: $this->readRequiredOption('field'),
                dryRun: (bool) $this->option('dry-run'),
            );
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Eloquent label patch completed.');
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

    private function readRequiredOption(string $name): string
    {
        $value = trim((string) $this->option($name));

        if ($value === '') {
            throw new RuntimeException(sprintf('Option [--%s] is required.', $name));
        }

        return $value;
    }
}
