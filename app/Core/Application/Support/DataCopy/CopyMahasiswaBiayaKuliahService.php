<?php

namespace App\Core\Application\Support\DataCopy;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use Illuminate\Support\Collection;
use RuntimeException;

final readonly class CopyMahasiswaBiayaKuliahService
{
    public function __construct(
        private MahasiswaBiayaKuliahSourceReaderInterface $sourceReader,
        private MahasiswaBiayaKuliahTargetRepositoryInterface $targetRepository,
        private TransactionManagerInterface $transactions,
    ) {}

    public function execute(CopyMahasiswaBiayaKuliahOptions $options): CopyMahasiswaBiayaKuliahResult
    {
        $result = new CopyMahasiswaBiayaKuliahResult();
        $result->sourceActiveRows = $this->sourceReader->countActiveRows($options);

        if (! $options->force && $this->targetRepository->countExistingRows() > 0) {
            throw new RuntimeException('Target public.mahasiswa_biaya_kuliah harus kosong sebelum proses copy dijalankan.');
        }

        $process = function () use ($options, $result): void {
            $buffer = [];
            $seenTargetKeys = [];

            foreach ($this->sourceReader->iterateActiveRows($options) as $row) {
                $buffer[] = $row;

                if (count($buffer) >= $options->chunk) {
                    $this->processChunk($buffer, $options, $result, $seenTargetKeys);
                    $buffer = [];
                }
            }

            if ($buffer !== []) {
                $this->processChunk($buffer, $options, $result, $seenTargetKeys);
            }

            if (! $options->dryRun) {
                $result->sequenceValue = $this->targetRepository->resetSequence();
            }
        };

        if ($options->dryRun) {
            $process();

            return $result;
        }

        $this->transactions->run($process);

        return $result;
    }

    /**
     * @param array<int, MahasiswaBiayaKuliahSourceRow> $rows
     * @param array<string, bool> $seenTargetKeys
     */
    private function processChunk(array $rows, CopyMahasiswaBiayaKuliahOptions $options, CopyMahasiswaBiayaKuliahResult $result, array &$seenTargetKeys): void
    {
        $nims = [];
        $komponenIds = [];
        $tahunIds = [];

        foreach ($rows as $row) {
            if ($row->nim !== null && trim($row->nim) !== '') {
                $nims[] = trim($row->nim);
            }

            $komponenIds[] = $row->idKomponenBiaya;
            $tahunIds[] = $row->idTahunAkademik;
        }

        $mahasiswaAccountIdsByNim = $this->targetRepository->findMahasiswaAccountIdsByNim(array_values(array_unique($nims)));
        $existingKomponen = $this->targetRepository->existingKomponenBiayaIds(array_values(array_unique($komponenIds)));
        $existingTahun = $this->targetRepository->existingTahunAkademikIds(array_values(array_unique($tahunIds)));
        $insertRows = [];

        foreach ($rows as $row) {
            $nim = $row->nim !== null ? trim($row->nim) : '';

            if ($nim === '') {
                $result->addSkip('nim_missing', $row);

                continue;
            }

            $mahasiswaAccountId = $mahasiswaAccountIdsByNim[$nim] ?? null;

            if ($mahasiswaAccountId === null) {
                $result->addSkip('mahasiswa_account_missing', $row);

                continue;
            }

            $result->matchedNimRows++;

            if (! isset($existingKomponen[$row->idKomponenBiaya])) {
                $result->addSkip('komponen_missing', $row);

                continue;
            }

            if (! isset($existingTahun[$row->idTahunAkademik])) {
                $result->addSkip('tahun_missing', $row);

                continue;
            }

            $targetKey = $mahasiswaAccountId.'|'.$row->idKomponenBiaya.'|'.$row->idTahunAkademik;

            if (isset($seenTargetKeys[$targetKey])) {
                $result->addSkip('duplicate_target_key', $row);

                continue;
            }

            $seenTargetKeys[$targetKey] = true;

            $result->validForeignKeyRows++;

            $insertRows[] = [
                'id' => $row->id,
                'id_mahasiswa_account' => $mahasiswaAccountId,
                'id_komponen_biaya' => $row->idKomponenBiaya,
                'id_tahun_akademik' => $row->idTahunAkademik,
                'tagihan' => $row->tagihan,
                'beasiswa' => $row->beasiswa,
                'pembayaran' => $row->pembayaran,
                'sisa' => $row->sisa,
                'is_lunas' => $row->isLunas,
                'log_notes' => $row->logNotes !== null ? json_encode($row->logNotes, JSON_UNESCAPED_SLASHES) : null,
                'created_at' => $row->createdAt,
                'updated_at' => $row->updatedAt,
                'deleted_at' => null,
            ];
        }

        if (! $options->dryRun) {
            $result->insertedRows += $this->targetRepository->insertRows($insertRows);

            return;
        }

        $result->insertedRows += count($insertRows);
    }
}
