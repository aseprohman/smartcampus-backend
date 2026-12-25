<?php

namespace App\Core\Application\Support\DataCopy;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use RuntimeException;
use Throwable;

final readonly class CopyBeasiswaPenerimaService
{
    public function __construct(
        private BeasiswaPenerimaSourceReaderInterface $sourceReader,
        private BeasiswaPenerimaTargetRepositoryInterface $targetRepository,
        private TransactionManagerInterface $transactions,
    ) {}

    public function execute(CopyBeasiswaPenerimaOptions $options): CopyBeasiswaPenerimaResult
    {
        $result = new CopyBeasiswaPenerimaResult();
        $result->sourceActiveHeaderRows = $this->sourceReader->countActiveHeaderRows($options);
        $result->sourceActiveDetailRows = $this->sourceReader->countActiveDetailRows($options);

        if (! $options->force && $this->targetRepository->countExistingHeaderRows() > 0) {
            throw new RuntimeException('Target public.beasiswa_penerima harus kosong sebelum proses copy dijalankan.');
        }

        if (! $options->force && $this->targetRepository->countExistingDetailRows() > 0) {
            throw new RuntimeException('Target public.beasiswa_penerima_komponen harus kosong sebelum proses copy dijalankan.');
        }

        if ($this->targetRepository->countMahasiswaBiayaKuliahRows() === 0) {
            throw new RuntimeException('Target public.mahasiswa_biaya_kuliah harus sudah terisi sebelum proses copy beasiswa dijalankan.');
        }

        $process = function () use ($options, $result): void {
            $this->processHeaders($options, $result);
            $this->processDetails($options, $result);

            if (! $options->dryRun) {
                $result->headerSequenceValue = $this->targetRepository->resetHeaderSequence();
                $result->detailSequenceValue = $this->targetRepository->resetDetailSequence();
            }
        };

        if ($options->dryRun) {
            $process();

            return $result;
        }

        $this->transactions->run($process);

        return $result;
    }

    private function processHeaders(CopyBeasiswaPenerimaOptions $options, CopyBeasiswaPenerimaResult $result): void
    {
        $buffer = [];
        $seenKeys = [];

        foreach ($this->sourceReader->iterateActiveHeaderRows($options) as $row) {
            $buffer[] = $row;

            if (count($buffer) >= $options->chunk) {
                $this->processHeaderChunk($buffer, $options, $result, $seenKeys);
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            $this->processHeaderChunk($buffer, $options, $result, $seenKeys);
        }
    }

    /**
     * @param array<int, BeasiswaPenerimaHeaderSourceRow> $rows
     * @param array<string, bool> $seenKeys
     */
    private function processHeaderChunk(
        array $rows,
        CopyBeasiswaPenerimaOptions $options,
        CopyBeasiswaPenerimaResult $result,
        array &$seenKeys,
    ): void {
        $nims = [];
        $beasiswaIds = [];
        $tahunIds = [];

        foreach ($rows as $row) {
            if ($row->nim !== null && trim($row->nim) !== '') {
                $nims[] = trim($row->nim);
            }

            if ($row->idBeasiswa !== null) {
                $beasiswaIds[] = $row->idBeasiswa;
            }

            if ($row->idTahunAkademik !== null) {
                $tahunIds[] = $row->idTahunAkademik;
            }
        }

        $mahasiswaAccountIds = $this->targetRepository->findMahasiswaAccountIdsByNim(array_values(array_unique($nims)));
        $existingBeasiswaIds = $this->targetRepository->existingBeasiswaIds(array_values(array_unique($beasiswaIds)));
        $existingTahunIds = $this->targetRepository->existingTahunAkademikIds(array_values(array_unique($tahunIds)));
        $insertRows = [];

        foreach ($rows as $row) {
            $nim = $row->nim !== null ? trim($row->nim) : '';

            if ($nim === '') {
                $result->addHeaderSkip('nim_missing', $row);

                continue;
            }

            $mahasiswaAccountId = $mahasiswaAccountIds[$nim] ?? null;

            if ($mahasiswaAccountId === null) {
                $result->addHeaderSkip('mahasiswa_account_missing', $row);

                continue;
            }

            $result->matchedNimHeaderRows++;

            if ($row->idBeasiswa === null || ! isset($existingBeasiswaIds[$row->idBeasiswa])) {
                $result->addHeaderSkip('beasiswa_missing', $row);

                continue;
            }

            if ($row->idTahunAkademik === null || ! isset($existingTahunIds[$row->idTahunAkademik])) {
                $result->addHeaderSkip('tahun_missing', $row);

                continue;
            }

            $jmlBeasiswa = null;

            if (! $row->isPersentase) {
                if ($row->nilaiNominal === null || $row->nilaiNominal <= 0) {
                    $result->addHeaderSkip('nominal_amount_missing', $row);

                    continue;
                }

                $jmlBeasiswa = $row->nilaiNominal;
            }

            $key = implode('|', [
                (string) $row->idBeasiswa,
                $nim,
                (string) $row->idTahunAkademik,
            ]);

            if (isset($seenKeys[$key])) {
                $result->addHeaderSkip('duplicate_header', $row);

                continue;
            }

            $seenKeys[$key] = true;
            $result->validHeaderRows++;

            $insertRows[] = [
                'id' => $row->id,
                'id_beasiswa' => $row->idBeasiswa,
                'id_mahasiswa_account' => $mahasiswaAccountId,
                'id_tahun_akademik' => $row->idTahunAkademik,
                'jml_beasiswa' => $jmlBeasiswa,
                'created_at' => $row->createdAt,
                'updated_at' => $row->updatedAt,
                'deleted_at' => null,
            ];
        }

        if (! $options->dryRun) {
            foreach ($insertRows as $index => $insertRow) {
                try {
                    $this->transactions->run(function () use ($insertRow): void {
                        $this->targetRepository->insertHeaderRows([$insertRow]);
                    });
                    $result->insertedHeaderRows++;
                } catch (Throwable) {
                    $result->validHeaderRows--;
                    $result->addHeaderSkip('trigger_allocation_failed', $rows[$index]);
                }
            }

            return;
        }

        $result->insertedHeaderRows += count($insertRows);
    }

    private function processDetails(CopyBeasiswaPenerimaOptions $options, CopyBeasiswaPenerimaResult $result): void
    {
        $buffer = [];
        $seenKeys = [];

        foreach ($this->sourceReader->iterateActiveDetailRows($options) as $row) {
            $buffer[] = $row;

            if (count($buffer) >= $options->chunk) {
                $this->processDetailChunk($buffer, $options, $result, $seenKeys);
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            $this->processDetailChunk($buffer, $options, $result, $seenKeys);
        }
    }

    /**
     * @param array<int, BeasiswaPenerimaDetailSourceRow> $rows
     * @param array<string, bool> $seenKeys
     */
    private function processDetailChunk(
        array $rows,
        CopyBeasiswaPenerimaOptions $options,
        CopyBeasiswaPenerimaResult $result,
        array &$seenKeys,
    ): void {
        $nims = [];
        $beasiswaIds = [];
        $komponenIds = [];
        $tahunIds = [];

        foreach ($rows as $row) {
            if ($row->nim !== null && trim($row->nim) !== '') {
                $nims[] = trim($row->nim);
            }

            if ($row->idBeasiswa !== null) {
                $beasiswaIds[] = $row->idBeasiswa;
            }

            if ($row->idKomponenBiaya !== null) {
                $komponenIds[] = $row->idKomponenBiaya;
            }

            if ($row->idTahunAkademik !== null) {
                $tahunIds[] = $row->idTahunAkademik;
            }
        }

        $mahasiswaAccountIds = $this->targetRepository->findMahasiswaAccountIdsByNim(array_values(array_unique($nims)));
        $existingBeasiswaIds = $this->targetRepository->existingBeasiswaIds(array_values(array_unique($beasiswaIds)));
        $existingKomponenIds = $this->targetRepository->existingKomponenBiayaIds(array_values(array_unique($komponenIds)));
        $existingTahunIds = $this->targetRepository->existingTahunAkademikIds(array_values(array_unique($tahunIds)));
        $insertRows = [];

        foreach ($rows as $row) {
            $nim = $row->nim !== null ? trim($row->nim) : '';

            if ($nim === '') {
                $result->addDetailSkip('nim_missing', $row);

                continue;
            }

            $mahasiswaAccountId = $mahasiswaAccountIds[$nim] ?? null;

            if ($mahasiswaAccountId === null) {
                $result->addDetailSkip('mahasiswa_account_missing', $row);

                continue;
            }

            $result->matchedNimDetailRows++;

            if ($row->idBeasiswa === null || ! isset($existingBeasiswaIds[$row->idBeasiswa])) {
                $result->addDetailSkip('beasiswa_missing', $row);

                continue;
            }

            if ($row->idTahunAkademik === null || ! isset($existingTahunIds[$row->idTahunAkademik])) {
                $result->addDetailSkip('tahun_missing', $row);

                continue;
            }

            if ($row->idKomponenBiaya === null || ! isset($existingKomponenIds[$row->idKomponenBiaya])) {
                $result->addDetailSkip('komponen_missing', $row);

                continue;
            }

            if ($row->jmlBeasiswa !== null && $row->jmlBeasiswa < 0) {
                $result->addDetailSkip('negative_jml_beasiswa', $row);

                continue;
            }

            $key = implode('|', [
                (string) $row->idBeasiswa,
                (string) $row->idKomponenBiaya,
                $nim,
                (string) $row->idTahunAkademik,
            ]);

            if (isset($seenKeys[$key])) {
                $result->addDetailSkip('duplicate_detail', $row);

                continue;
            }

            $seenKeys[$key] = true;
            $result->validDetailRows++;

            $insertRows[] = [
                'id' => $row->id,
                'id_beasiswa' => $row->idBeasiswa,
                'id_komponen_biaya' => $row->idKomponenBiaya,
                'id_tahun_akademik' => $row->idTahunAkademik,
                'id_mahasiswa_account' => $mahasiswaAccountId,
                'jml_beasiswa' => $row->jmlBeasiswa,
                'created_at' => $row->createdAt,
                'updated_at' => $row->updatedAt,
                'deleted_at' => null,
            ];
        }

        if (! $options->dryRun) {
            $result->insertedDetailRows += $this->targetRepository->insertDetailRows($insertRows);

            return;
        }

        $result->insertedDetailRows += count($insertRows);
    }
}
