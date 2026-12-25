<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\DataCopy\CopyMahasiswaOptions;
use App\Core\Application\Support\DataCopy\CopyMahasiswaService;
use Illuminate\Console\Command;
use RuntimeException;

final class CopyMahasiswaCommand extends Command
{
    protected $signature = 'core:data:copy-mahasiswa
        {--source-host=pgdb : Host database source siakad_unfari}
        {--source-port=5432 : Port database source}
        {--source-database=siakad_unfari : Nama database source}
        {--source-username=postgres : Username database source}
        {--source-password=rahasia : Password database source}
        {--chunk=1000 : Ukuran batch pembacaan dan upsert}
        {--dry-run : Hitung hasil sync tanpa menulis ke target}';

    protected $description = 'Sinkronkan data mahasiswa, master referensi wajib, dan child operasional dari siakad_unfari ke database aktif.';

    public function __construct(
        private readonly CopyMahasiswaService $service,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $chunk = (int) $this->option('chunk');

            if ($chunk <= 0) {
                $this->error('Option --chunk harus bernilai bilangan bulat positif.');

                return self::FAILURE;
            }

            $result = $this->service->execute(new CopyMahasiswaOptions(
                sourceHost: trim((string) $this->option('source-host')),
                sourcePort: (int) $this->option('source-port'),
                sourceDatabase: trim((string) $this->option('source-database')),
                sourceUsername: trim((string) $this->option('source-username')),
                sourcePassword: (string) $this->option('source-password'),
                chunk: $chunk,
                dryRun: (bool) $this->option('dry-run'),
            ));
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Copy mahasiswa completed.');

        foreach ($result->tableStats as $table => $stats) {
            $this->line(sprintf(
                ' - %s: source=%d upserted=%d skipped=%d sequence=%s',
                $table,
                $stats['source_rows'],
                $stats['upserted_rows'],
                $stats['skipped_rows'],
                $stats['sequence_value'] === null ? '-' : (string) $stats['sequence_value'],
            ));
        }

        foreach ($result->skipBreakdown as $reason => $count) {
            $this->line(sprintf('   [skip-breakdown] %s=%d', $reason, $count));
        }

        foreach ($result->sampleSkips as $item) {
            $this->line(sprintf(
                '   [skip] table=%s id=%s reason=%s',
                (string) ($item['table'] ?? '-'),
                (string) ($item['id'] ?? '-'),
                (string) ($item['reason'] ?? '-'),
            ));
        }

        return self::SUCCESS;
    }
}
