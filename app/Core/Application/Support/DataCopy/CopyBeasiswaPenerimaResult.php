<?php

namespace App\Core\Application\Support\DataCopy;

final class CopyBeasiswaPenerimaResult
{
    public int $sourceActiveHeaderRows = 0;

    public int $sourceActiveDetailRows = 0;

    public int $matchedNimHeaderRows = 0;

    public int $matchedNimDetailRows = 0;

    public int $validHeaderRows = 0;

    public int $validDetailRows = 0;

    public int $insertedHeaderRows = 0;

    public int $insertedDetailRows = 0;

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
        'beasiswa_missing' => 0,
        'tahun_missing' => 0,
        'nominal_amount_missing' => 0,
        'duplicate_header' => 0,
        'trigger_allocation_failed' => 0,
    ];

    /**
     * @var array<string, int>
     */
    public array $detailSkipBreakdown = [
        'nim_missing' => 0,
        'mahasiswa_account_missing' => 0,
        'beasiswa_missing' => 0,
        'tahun_missing' => 0,
        'komponen_missing' => 0,
        'negative_jml_beasiswa' => 0,
        'duplicate_detail' => 0,
    ];

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $headerSampleMismatches = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $detailSampleMismatches = [];

    public function addHeaderSkip(string $reason, BeasiswaPenerimaHeaderSourceRow $row): void
    {
        $this->skippedHeaderRows++;
        $this->headerSkipBreakdown[$reason] = ($this->headerSkipBreakdown[$reason] ?? 0) + 1;

        if (count($this->headerSampleMismatches) >= 10) {
            return;
        }

        $this->headerSampleMismatches[] = [
            'id' => $row->id,
            'nim' => $row->nim,
            'id_beasiswa' => $row->idBeasiswa,
            'id_tahun_akademik' => $row->idTahunAkademik,
            'nilai_nominal' => $row->nilaiNominal,
            'is_persentase' => $row->isPersentase,
            'reason' => $reason,
        ];
    }

    public function addDetailSkip(string $reason, BeasiswaPenerimaDetailSourceRow $row): void
    {
        $this->skippedDetailRows++;
        $this->detailSkipBreakdown[$reason] = ($this->detailSkipBreakdown[$reason] ?? 0) + 1;

        if (count($this->detailSampleMismatches) >= 10) {
            return;
        }

        $this->detailSampleMismatches[] = [
            'id' => $row->id,
            'nim' => $row->nim,
            'id_beasiswa' => $row->idBeasiswa,
            'id_komponen_biaya' => $row->idKomponenBiaya,
            'id_tahun_akademik' => $row->idTahunAkademik,
            'jml_beasiswa' => $row->jmlBeasiswa,
            'reason' => $reason,
        ];
    }
}
