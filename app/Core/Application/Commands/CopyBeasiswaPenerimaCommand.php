<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\DataCopy\CopyBeasiswaPenerimaOptions;
use App\Core\Application\Support\DataCopy\CopyBeasiswaPenerimaService;
use Illuminate\Console\Command;
use RuntimeException;

final class CopyBeasiswaPenerimaCommand extends Command
{
    protected $signature = 'core:data:copy-beasiswa-penerima
        {--source-host=pgdb : Host database source siakad_unfari}
        {--source-port=5432 : Port database source}
        {--source-database=siakad_unfari : Nama database source}
        {--source-username=postgres : Username database source}
        {--source-password=rahasia : Password database source}
        {--chunk=1000 : Ukuran batch pembacaan dan insert}
        {--dry-run : Hitung hasil copy tanpa menulis ke target}
        {--force : Lewati guard target kosong}';

    protected $description = 'Salin data beasiswa_penerima dan beasiswa_penerima_komponen dari siakad_unfari ke database aktif.';

    public function __construct(
        private readonly CopyBeasiswaPenerimaService $service,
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

            $result = $this->service->execute(new CopyBeasiswaPenerimaOptions(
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

        $this->info('Copy beasiswa penerima completed.');
        $this->line(sprintf(' - source active header rows: %d', $result->sourceActiveHeaderRows));
        $this->line(sprintf(' - source active detail rows: %d', $result->sourceActiveDetailRows));
        $this->line(sprintf(' - matched nim header rows: %d', $result->matchedNimHeaderRows));
        $this->line(sprintf(' - matched nim detail rows: %d', $result->matchedNimDetailRows));
        $this->line(sprintf(' - valid header rows: %d', $result->validHeaderRows));
        $this->line(sprintf(' - valid detail rows: %d', $result->validDetailRows));
        $this->line(sprintf(' - inserted header rows: %d', $result->insertedHeaderRows));
        $this->line(sprintf(' - inserted detail rows: %d', $result->insertedDetailRows));
        $this->line(sprintf(' - skipped header rows: %d', $result->skippedHeaderRows));
        $this->line(sprintf(' - skipped detail rows: %d', $result->skippedDetailRows));
        $this->line(sprintf(' - header sequence value: %s', $result->headerSequenceValue === null ? '-' : (string) $result->headerSequenceValue));
        $this->line(sprintf(' - detail sequence value: %s', $result->detailSequenceValue === null ? '-' : (string) $result->detailSequenceValue));
        $this->line(sprintf(
            ' - header skip breakdown: nim_missing=%d, mahasiswa_account_missing=%d, beasiswa_missing=%d, tahun_missing=%d, nominal_amount_missing=%d, duplicate_header=%d, trigger_allocation_failed=%d',
            $result->headerSkipBreakdown['nim_missing'] ?? 0,
            $result->headerSkipBreakdown['mahasiswa_account_missing'] ?? 0,
            $result->headerSkipBreakdown['beasiswa_missing'] ?? 0,
            $result->headerSkipBreakdown['tahun_missing'] ?? 0,
            $result->headerSkipBreakdown['nominal_amount_missing'] ?? 0,
            $result->headerSkipBreakdown['duplicate_header'] ?? 0,
            $result->headerSkipBreakdown['trigger_allocation_failed'] ?? 0,
        ));
        $this->line(sprintf(
            ' - detail skip breakdown: nim_missing=%d, mahasiswa_account_missing=%d, beasiswa_missing=%d, tahun_missing=%d, komponen_missing=%d, negative_jml_beasiswa=%d, duplicate_detail=%d',
            $result->detailSkipBreakdown['nim_missing'] ?? 0,
            $result->detailSkipBreakdown['mahasiswa_account_missing'] ?? 0,
            $result->detailSkipBreakdown['beasiswa_missing'] ?? 0,
            $result->detailSkipBreakdown['tahun_missing'] ?? 0,
            $result->detailSkipBreakdown['komponen_missing'] ?? 0,
            $result->detailSkipBreakdown['negative_jml_beasiswa'] ?? 0,
            $result->detailSkipBreakdown['duplicate_detail'] ?? 0,
        ));

        foreach ($result->headerSampleMismatches as $item) {
            $this->line(sprintf(
                '   [header-skip] id=%s nim=%s beasiswa=%s tahun=%s nominal=%s is_persentase=%s reason=%s',
                (string) ($item['id'] ?? '-'),
                (string) ($item['nim'] ?? '-'),
                (string) ($item['id_beasiswa'] ?? '-'),
                (string) ($item['id_tahun_akademik'] ?? '-'),
                (string) ($item['nilai_nominal'] ?? '-'),
                isset($item['is_persentase']) ? ((bool) $item['is_persentase'] ? 'true' : 'false') : '-',
                (string) ($item['reason'] ?? '-'),
            ));
        }

        foreach ($result->detailSampleMismatches as $item) {
            $this->line(sprintf(
                '   [detail-skip] id=%s nim=%s beasiswa=%s komponen=%s tahun=%s jml_beasiswa=%s reason=%s',
                (string) ($item['id'] ?? '-'),
                (string) ($item['nim'] ?? '-'),
                (string) ($item['id_beasiswa'] ?? '-'),
                (string) ($item['id_komponen_biaya'] ?? '-'),
                (string) ($item['id_tahun_akademik'] ?? '-'),
                (string) ($item['jml_beasiswa'] ?? '-'),
                (string) ($item['reason'] ?? '-'),
            ));
        }

        return self::SUCCESS;
    }
}
