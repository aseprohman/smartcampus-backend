<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\DataCopy\CopyMahasiswaPembayaranOptions;
use App\Core\Application\Support\DataCopy\CopyMahasiswaPembayaranService;
use Illuminate\Console\Command;
use RuntimeException;

final class CopyMahasiswaPembayaranCommand extends Command
{
    protected $signature = 'core:data:copy-mahasiswa-pembayaran
        {--source-host=pgdb : Host database source siakad_unfari}
        {--source-port=5432 : Port database source}
        {--source-database=siakad_unfari : Nama database source}
        {--source-username=postgres : Username database source}
        {--source-password=rahasia : Password database source}
        {--chunk=1000 : Ukuran batch pembacaan dan insert}
        {--dry-run : Hitung hasil copy tanpa menulis ke target}
        {--force : Kompatibilitas legacy, saat ini tidak mem-bypass validasi incremental apa pun}';

    protected $description = 'Salin data mahasiswa_biaya_pembayaran dan mahasiswa_biaya_pembayaran_kombi dari siakad_unfari ke database aktif.';

    public function __construct(
        private readonly CopyMahasiswaPembayaranService $service,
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

            $result = $this->service->execute(new CopyMahasiswaPembayaranOptions(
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

        $this->info('Copy mahasiswa pembayaran completed.');
        $this->line(sprintf(' - source active header rows: %d', $result->sourceActiveHeaderRows));
        $this->line(sprintf(' - source active detail rows: %d', $result->sourceActiveDetailRows));
        $this->line(sprintf(' - matched nim header rows: %d', $result->matchedNimHeaderRows));
        $this->line(sprintf(' - valid header rows: %d', $result->validHeaderRows));
        $this->line(sprintf(' - valid detail rows: %d', $result->validDetailRows));
        $this->line(sprintf(' - inserted header rows: %d', $result->insertedHeaderRows));
        $this->line(sprintf(' - inserted detail rows: %d', $result->insertedDetailRows));
        $this->line(sprintf(' - existing header rows skipped: %d', $result->existingHeaderRows));
        $this->line(sprintf(' - existing detail rows skipped: %d', $result->existingDetailRows));
        $this->line(sprintf(' - placeholder metode used: %d', $result->placeholderMetodeUsed));
        $this->line(sprintf(' - tahun mapped: %d', $result->tahunMapped));
        $this->line(sprintf(' - tahun mapping missing: %d', $result->tahunMappingMissing));
        $this->line(sprintf(' - skipped header rows: %d', $result->skippedHeaderRows));
        $this->line(sprintf(' - skipped detail rows: %d', $result->skippedDetailRows));
        $this->line(sprintf(' - header sequence value: %s', $result->headerSequenceValue === null ? '-' : (string) $result->headerSequenceValue));
        $this->line(sprintf(' - detail sequence value: %s', $result->detailSequenceValue === null ? '-' : (string) $result->detailSequenceValue));
        $this->line(sprintf(
            ' - header skip breakdown: nim_missing=%d, mahasiswa_account_missing=%d, metode_missing=%d, vendor_missing=%d, tahun_missing=%d, tgl_bayar_missing=%d, negative_jml_bayar=%d, duplicate_header=%d, existing_header=%d',
            $result->headerSkipBreakdown['nim_missing'] ?? 0,
            $result->headerSkipBreakdown['mahasiswa_account_missing'] ?? 0,
            $result->headerSkipBreakdown['metode_missing'] ?? 0,
            $result->headerSkipBreakdown['vendor_missing'] ?? 0,
            $result->headerSkipBreakdown['tahun_missing'] ?? 0,
            $result->headerSkipBreakdown['tgl_bayar_missing'] ?? 0,
            $result->headerSkipBreakdown['negative_jml_bayar'] ?? 0,
            $result->headerSkipBreakdown['duplicate_header'] ?? 0,
            $result->headerSkipBreakdown['existing_header'] ?? 0,
        ));
        $this->line(sprintf(
            ' - detail skip breakdown: header_missing=%d, invoice_kombi_missing=%d, mahasiswa_biaya_kuliah_missing=%d, komponen_missing=%d, negative_jml_bayar=%d, duplicate_detail=%d, detail_total_exceeds_header=%d, existing_detail=%d',
            $result->detailSkipBreakdown['header_missing'] ?? 0,
            $result->detailSkipBreakdown['invoice_kombi_missing'] ?? 0,
            $result->detailSkipBreakdown['mahasiswa_biaya_kuliah_missing'] ?? 0,
            $result->detailSkipBreakdown['komponen_missing'] ?? 0,
            $result->detailSkipBreakdown['negative_jml_bayar'] ?? 0,
            $result->detailSkipBreakdown['duplicate_detail'] ?? 0,
            $result->detailSkipBreakdown['detail_total_exceeds_header'] ?? 0,
            $result->detailSkipBreakdown['existing_detail'] ?? 0,
        ));

        foreach ($result->headerSampleMismatches as $item) {
            $this->line(sprintf(
                '   [header-skip] id=%s nim=%s metode=%s vendor=%s tahun=%s jml_bayar=%s reason=%s',
                (string) ($item['id'] ?? '-'),
                (string) ($item['nim'] ?? '-'),
                (string) ($item['id_metode_pembayaran'] ?? '-'),
                (string) ($item['id_payment_vendor'] ?? '-'),
                (string) ($item['id_tahun_akademik'] ?? '-'),
                (string) ($item['jml_bayar'] ?? '-'),
                (string) ($item['reason'] ?? '-'),
            ));
        }

        foreach ($result->detailSampleMismatches as $item) {
            $this->line(sprintf(
                '   [detail-skip] id=%s header=%s invoice_kombi=%s komponen=%s jml_bayar=%s reason=%s',
                (string) ($item['id'] ?? '-'),
                (string) ($item['source_header_id'] ?? '-'),
                (string) ($item['invoice_kombi_id'] ?? '-'),
                (string) ($item['id_komponen_biaya'] ?? '-'),
                (string) ($item['jml_bayar'] ?? '-'),
                (string) ($item['reason'] ?? '-'),
            ));
        }

        return self::SUCCESS;
    }
}
