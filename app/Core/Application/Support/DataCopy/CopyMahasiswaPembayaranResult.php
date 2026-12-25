<?php

namespace App\Core\Application\Support\DataCopy;

final class CopyMahasiswaPembayaranResult
{
    public int $sourceActiveHeaderRows = 0;

    public int $sourceActiveDetailRows = 0;

    public int $matchedNimHeaderRows = 0;

    public int $validHeaderRows = 0;

    public int $validDetailRows = 0;

    public int $insertedHeaderRows = 0;

    public int $insertedDetailRows = 0;

    public int $existingHeaderRows = 0;

    public int $existingDetailRows = 0;

    public int $placeholderMetodeUsed = 0;

    public int $tahunMapped = 0;

    public int $tahunMappingMissing = 0;

    public int $skippedHeaderRows = 0;

    public int $skippedDetailRows = 0;

    public ?int $headerSequenceValue = null;

    public ?int $detailSequenceValue = null;

    /**
     * @var array<string, int>
     */
    public array $headerSkipBreakdown = [
        'nim_missing' => 0,
        'mahasiswa_account_missing' => 0,
        'metode_missing' => 0,
        'vendor_missing' => 0,
        'tahun_missing' => 0,
        'tgl_bayar_missing' => 0,
        'negative_jml_bayar' => 0,
        'duplicate_header' => 0,
        'existing_header' => 0,
    ];

    /**
     * @var array<string, int>
     */
    public array $detailSkipBreakdown = [
        'header_missing' => 0,
        'invoice_kombi_missing' => 0,
        'mahasiswa_biaya_kuliah_missing' => 0,
        'komponen_missing' => 0,
        'negative_jml_bayar' => 0,
        'duplicate_detail' => 0,
        'detail_total_exceeds_header' => 0,
        'existing_detail' => 0,
    ];

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $headerSampleMismatches = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $detailSampleMismatches = [];

    public function addHeaderSkip(string $reason, MahasiswaPembayaranHeaderSourceRow $row): void
    {
        $this->skippedHeaderRows++;
        $this->headerSkipBreakdown[$reason] = ($this->headerSkipBreakdown[$reason] ?? 0) + 1;

        if (count($this->headerSampleMismatches) >= 10) {
            return;
        }

        $this->headerSampleMismatches[] = [
            'id' => $row->id,
            'nim' => $row->nim,
            'id_metode_pembayaran' => $row->idMetodePembayaran,
            'id_payment_vendor' => $row->idPaymentVendor,
            'id_tahun_akademik' => $row->idTahunAkademik,
            'jml_bayar' => $row->jmlBayar,
            'reason' => $reason,
        ];
    }

    public function addDetailSkip(string $reason, MahasiswaPembayaranDetailSourceRow $row): void
    {
        $this->skippedDetailRows++;
        $this->detailSkipBreakdown[$reason] = ($this->detailSkipBreakdown[$reason] ?? 0) + 1;

        if (count($this->detailSampleMismatches) >= 10) {
            return;
        }

        $this->detailSampleMismatches[] = [
            'id' => $row->id,
            'source_header_id' => $row->sourceHeaderId,
            'invoice_kombi_id' => $row->invoiceKombiId,
            'mahasiswa_biaya_kuliah_id' => $row->mahasiswaBiayaKuliahId,
            'id_komponen_biaya' => $row->idKomponenBiaya,
            'jml_bayar' => $row->jmlBayar,
            'reason' => $reason,
        ];
    }
}
