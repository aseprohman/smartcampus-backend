<?php

namespace App\Core\Application\Support\DataCopy;

final class CopyMahasiswaBiayaKuliahResult
{
    public int $sourceActiveRows = 0;

    public int $matchedNimRows = 0;

    public int $validForeignKeyRows = 0;

    public int $insertedRows = 0;

    public int $skippedRows = 0;

    public ?int $sequenceValue = null;

    /**
     * @var array<string, int>
     */
    public array $skipBreakdown = [
        'nim_missing' => 0,
        'mahasiswa_account_missing' => 0,
        'komponen_missing' => 0,
        'tahun_missing' => 0,
        'duplicate_target_key' => 0,
    ];

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $sampleMismatches = [];

    public function addSkip(string $reason, MahasiswaBiayaKuliahSourceRow $row): void
    {
        $this->skippedRows++;
        $this->skipBreakdown[$reason] = ($this->skipBreakdown[$reason] ?? 0) + 1;

        if (count($this->sampleMismatches) >= 10) {
            return;
        }

        $this->sampleMismatches[] = [
            'id' => $row->id,
            'nim' => $row->nim,
            'id_mahasiswa' => $row->idMahasiswa,
            'id_komponen_biaya' => $row->idKomponenBiaya,
            'id_tahun_akademik' => $row->idTahunAkademik,
            'reason' => $reason,
        ];
    }
}
