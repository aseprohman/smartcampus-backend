<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\DataCopy\CopyMahasiswaBiayaKuliahOptions;
use App\Core\Application\Support\DataCopy\CopyMahasiswaBiayaKuliahService;
use Illuminate\Console\Command;
use RuntimeException;

final class CopyMahasiswaBiayaKuliahCommand extends Command
{
    protected $signature = 'core:data:copy-mahasiswa-biaya-kuliah
        {--source-host=pgdb : Host database source siakad_unfari}
        {--source-port=5432 : Port database source}
        {--source-database=siakad_unfari : Nama database source}
        {--source-username=postgres : Username database source}
        {--source-password=rahasia : Password database source}
        {--chunk=1000 : Ukuran batch pembacaan dan insert}
        {--dry-run : Hitung hasil copy tanpa menulis ke target}
        {--force : Lewati guard target kosong}';

    protected $description = 'Salin data mahasiswa_biaya_kuliah dari siakad_unfari ke database aktif dengan mapping mahasiswa via nim.';

    public function __construct(
        private readonly CopyMahasiswaBiayaKuliahService $service,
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

            $result = $this->service->execute(new CopyMahasiswaBiayaKuliahOptions(
                sourceHost: trim((string) $this->option('source-host')),
                sourcePort: (int) $this->option('source-port'),
                sourceDatabase: trim((string) $this->option('source-database')),
                sourceUsername: trim((string) $this->option('source-username')),
                sourcePassword: (string) $this->option('source-password'),
                chunk: $chunk,
                dryRun: (bool) $this->option('dry-run'),
                force: (bool) $this->option('force'),
            ));
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Copy mahasiswa_biaya_kuliah completed.');
        $this->line(sprintf(' - source active rows: %d', $result->sourceActiveRows));
        $this->line(sprintf(' - matched nim rows: %d', $result->matchedNimRows));
        $this->line(sprintf(' - valid fk rows: %d', $result->validForeignKeyRows));
        $this->line(sprintf(' - inserted rows: %d', $result->insertedRows));
        $this->line(sprintf(' - skipped rows: %d', $result->skippedRows));
        $this->line(sprintf(' - sequence value: %s', $result->sequenceValue === null ? '-' : (string) $result->sequenceValue));
        $this->line(sprintf(
            ' - skip breakdown: nim_missing=%d, mahasiswa_account_missing=%d, komponen_missing=%d, tahun_missing=%d, duplicate_target_key=%d',
            $result->skipBreakdown['nim_missing'] ?? 0,
            $result->skipBreakdown['mahasiswa_account_missing'] ?? 0,
            $result->skipBreakdown['komponen_missing'] ?? 0,
            $result->skipBreakdown['tahun_missing'] ?? 0,
            $result->skipBreakdown['duplicate_target_key'] ?? 0,
        ));

        foreach ($result->sampleMismatches as $item) {
            $this->line(sprintf(
                '   [skip] id=%s nim=%s komponen=%s tahun=%s reason=%s',
                (string) ($item['id'] ?? '-'),
                (string) ($item['nim'] ?? '-'),
                (string) ($item['id_komponen_biaya'] ?? '-'),
                (string) ($item['id_tahun_akademik'] ?? '-'),
                (string) ($item['reason'] ?? '-'),
            ));
        }

        return self::SUCCESS;
    }
}
