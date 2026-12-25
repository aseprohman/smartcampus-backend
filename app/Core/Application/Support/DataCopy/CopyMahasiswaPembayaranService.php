<?php

namespace App\Core\Application\Support\DataCopy;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use RuntimeException;

final readonly class CopyMahasiswaPembayaranService
{
    private const PLACEHOLDER_METODE_PEMBAYARAN_ID = DatabaseMahasiswaPembayaranTargetRepository::PLACEHOLDER_METODE_PEMBAYARAN_ID;

    private const PLACEHOLDER_METODE_PEMBAYARAN_LABEL = DatabaseMahasiswaPembayaranTargetRepository::PLACEHOLDER_METODE_PEMBAYARAN_LABEL;

    public function __construct(
        private MahasiswaPembayaranSourceReaderInterface $sourceReader,
        private MahasiswaPembayaranTargetRepositoryInterface $targetRepository,
        private TransactionManagerInterface $transactions,
    ) {}

    public function execute(CopyMahasiswaPembayaranOptions $options): CopyMahasiswaPembayaranResult
    {
        $result = new CopyMahasiswaPembayaranResult();
        $result->sourceActiveHeaderRows = $this->sourceReader->countActiveHeaderRows($options);
        $result->sourceActiveDetailRows = $this->sourceReader->countActiveDetailRows($options);

        if ($this->targetRepository->countMahasiswaBiayaKuliahRows() === 0) {
            throw new RuntimeException('Target public.mahasiswa_biaya_kuliah harus sudah terisi sebelum proses copy pembayaran dijalankan.');
        }

        $process = function () use ($options, $result): void {
            if (! $options->dryRun) {
                $this->targetRepository->ensurePlaceholderMetodePembayaran(
                    self::PLACEHOLDER_METODE_PEMBAYARAN_ID,
                    self::PLACEHOLDER_METODE_PEMBAYARAN_LABEL,
                );
            }

            [$headerMap, $duplicateHeaderMap, $headerAmounts] = $this->processHeaders($options, $result);
            $this->processDetails($options, $result, $headerMap, $duplicateHeaderMap, $headerAmounts);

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

    /**
     * @return array{0: array<int, int>, 1: array<int, int>, 2: array<int, int>}
     */
    private function processHeaders(CopyMahasiswaPembayaranOptions $options, CopyMahasiswaPembayaranResult $result): array
    {
        $buffer = [];
        $seenHeaderKeys = [];
        $duplicateHeaderMap = [];
        $keptHeaderIds = [];
        $headerAmounts = [];

        foreach ($this->sourceReader->iterateActiveHeaderRows($options) as $row) {
            $buffer[] = $row;

            if (count($buffer) >= $options->chunk) {
                $this->processHeaderChunk($buffer, $options, $result, $seenHeaderKeys, $duplicateHeaderMap, $keptHeaderIds, $headerAmounts);
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            $this->processHeaderChunk($buffer, $options, $result, $seenHeaderKeys, $duplicateHeaderMap, $keptHeaderIds, $headerAmounts);
        }

        return [$keptHeaderIds, $duplicateHeaderMap, $headerAmounts];
    }

    /**
     * @param array<int, MahasiswaPembayaranHeaderSourceRow> $rows
     * @param array<string, int> $seenHeaderKeys
     * @param array<int, int> $duplicateHeaderMap
     * @param array<int, int> $keptHeaderIds
     * @param array<int, int> $headerAmounts
     */
    private function processHeaderChunk(
        array $rows,
        CopyMahasiswaPembayaranOptions $options,
        CopyMahasiswaPembayaranResult $result,
        array &$seenHeaderKeys,
        array &$duplicateHeaderMap,
        array &$keptHeaderIds,
        array &$headerAmounts,
    ): void {
        $nims = [];
        $metodeIds = [];
        $vendorIds = [];
        $tahunIds = [];
        $headerIds = [];

        foreach ($rows as $row) {
            $headerIds[] = $row->id;

            if ($row->nim !== null && trim($row->nim) !== '') {
                $nims[] = trim($row->nim);
            }

            if ($row->idMetodePembayaran !== null) {
                $metodeIds[] = $row->idMetodePembayaran;
            }

            if ($row->idPaymentVendor !== null) {
                $vendorIds[] = $row->idPaymentVendor;
            }

            if ($row->idTahunAkademik !== null) {
                $tahunIds[] = $row->idTahunAkademik;
            }
        }

        $mahasiswaAccountIdsByNim = $this->targetRepository->findMahasiswaAccountIdsByNim(array_values(array_unique($nims)));
        $existingMetode = $this->targetRepository->existingMetodePembayaranIds(array_values(array_unique($metodeIds)));
        $existingVendors = $this->targetRepository->existingPaymentVendorIds(array_values(array_unique($vendorIds)));
        $tahunMapping = $this->targetRepository->mapTahunAkademikIds(array_values(array_unique($tahunIds)));
        $existingHeaders = $this->targetRepository->existingHeaderIds(array_values(array_unique($headerIds)));
        $insertRows = [];

        foreach ($rows as $row) {
            $nim = $row->nim !== null ? trim($row->nim) : '';

            if ($nim === '') {
                $result->addHeaderSkip('nim_missing', $row);

                continue;
            }

            $mahasiswaAccountId = $mahasiswaAccountIdsByNim[$nim] ?? null;

            if ($mahasiswaAccountId === null) {
                $result->addHeaderSkip('mahasiswa_account_missing', $row);

                continue;
            }

            $result->matchedNimHeaderRows++;

            $metodePembayaranId = $row->idMetodePembayaran;

            if ($metodePembayaranId === null) {
                $metodePembayaranId = self::PLACEHOLDER_METODE_PEMBAYARAN_ID;
                $result->placeholderMetodeUsed++;
            } elseif (! isset($existingMetode[$metodePembayaranId])) {
                $result->addHeaderSkip('metode_missing', $row);

                continue;
            }

            if ($row->idPaymentVendor !== null && ! isset($existingVendors[$row->idPaymentVendor])) {
                $result->addHeaderSkip('vendor_missing', $row);

                continue;
            }

            if ($row->idTahunAkademik === null) {
                $result->addHeaderSkip('tahun_missing', $row);

                continue;
            }

            $mappedTahunAkademikId = $tahunMapping[$row->idTahunAkademik] ?? null;

            if ($mappedTahunAkademikId === null) {
                $result->tahunMappingMissing++;
                $result->addHeaderSkip('tahun_missing', $row);

                continue;
            }

            $result->tahunMapped++;

            if ($row->tglBayar === null || trim($row->tglBayar) === '') {
                $result->addHeaderSkip('tgl_bayar_missing', $row);

                continue;
            }

            if ($row->jmlBayar < 0) {
                $result->addHeaderSkip('negative_jml_bayar', $row);

                continue;
            }

            $key = implode('|', [
                $nim,
                $row->tglBayar ?? '',
                $row->idMetodePembayaran ?? '',
                $row->jmlBayar,
                $row->idTahunAkademik ?? '',
                trim((string) ($row->transactionId ?? '')),
            ]);

            if (isset($seenHeaderKeys[$key])) {
                $duplicateHeaderMap[$row->id] = $seenHeaderKeys[$key];
                $result->addHeaderSkip('duplicate_header', $row);

                continue;
            }

            $seenHeaderKeys[$key] = $row->id;
            $keptHeaderIds[$row->id] = $row->id;
            $headerAmounts[$row->id] = $row->jmlBayar;
            $result->validHeaderRows++;

            if (isset($existingHeaders[$row->id])) {
                $result->existingHeaderRows++;
                $result->skippedHeaderRows++;
                $result->headerSkipBreakdown['existing_header'] = ($result->headerSkipBreakdown['existing_header'] ?? 0) + 1;

                continue;
            }

            $insertRows[] = [
                'id' => $row->id,
                'id_mahasiswa_account' => $mahasiswaAccountId,
                'tgl_bayar' => $row->tglBayar,
                'id_metode_pembayaran' => $metodePembayaranId,
                'cara_bayar' => $row->caraBayar,
                'jml_bayar' => $row->jmlBayar,
                'id_file_bukti' => null,
                'is_verified' => $row->isVerified ?? false,
                'log_messages' => $row->logEdit !== null ? json_encode($row->logEdit, JSON_UNESCAPED_SLASHES) : null,
                'id_payment_vendor' => $row->idPaymentVendor,
                'transaction_id' => $row->transactionId,
                'id_payment_order' => $row->idPaymentOrder,
                'id_tahun_akademik' => $mappedTahunAkademikId,
                'is_voucher' => $row->isVoucher,
                'created_by' => null,
                'updated_by' => null,
                'deleted_by' => null,
                'created_at' => $row->createdAt,
                'updated_at' => $row->updatedAt,
                'deleted_at' => null,
            ];
        }

        if (! $options->dryRun) {
            $result->insertedHeaderRows += $this->targetRepository->insertHeaderRows($insertRows);

            return;
        }

        $result->insertedHeaderRows += count($insertRows);
    }

    /**
     * @param array<int, int> $keptHeaderIds
     * @param array<int, int> $duplicateHeaderMap
     * @param array<int, int> $headerAmounts
     */
    private function processDetails(
        CopyMahasiswaPembayaranOptions $options,
        CopyMahasiswaPembayaranResult $result,
        array $keptHeaderIds,
        array $duplicateHeaderMap,
        array $headerAmounts,
    ): void {
        $buffer = [];
        $seenDetailKeys = [];
        $candidateRowsByHeader = [];
        $candidateSourceRowsByHeader = [];
        $detailTotalsByHeader = [];

        foreach ($this->sourceReader->iterateActiveDetailRows($options) as $row) {
            $buffer[] = $row;

            if (count($buffer) >= $options->chunk) {
                $this->processDetailChunk(
                    $buffer,
                    $result,
                    $keptHeaderIds,
                    $duplicateHeaderMap,
                    $seenDetailKeys,
                    $candidateRowsByHeader,
                    $candidateSourceRowsByHeader,
                    $detailTotalsByHeader,
                );
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            $this->processDetailChunk(
                $buffer,
                $result,
                $keptHeaderIds,
                $duplicateHeaderMap,
                $seenDetailKeys,
                $candidateRowsByHeader,
                $candidateSourceRowsByHeader,
                $detailTotalsByHeader,
            );
        }

        $insertRows = [];

        foreach ($candidateRowsByHeader as $headerId => $rows) {
            $headerTotal = $headerAmounts[$headerId] ?? null;
            $detailTotal = $detailTotalsByHeader[$headerId] ?? 0;

            if ($headerTotal === null || $detailTotal > $headerTotal) {
                foreach ($candidateSourceRowsByHeader[$headerId] ?? [] as $sourceRow) {
                    $result->validDetailRows--;
                    $result->addDetailSkip('detail_total_exceeds_header', $sourceRow);
                }

                continue;
            }

            foreach ($rows as $row) {
                $insertRows[] = $row;
            }
        }

        if (! $options->dryRun) {
            $result->insertedDetailRows += $this->targetRepository->insertDetailRows($insertRows);

            return;
        }

        $result->insertedDetailRows += count($insertRows);
    }

    /**
     * @param array<int, MahasiswaPembayaranDetailSourceRow> $rows
     * @param array<int, int> $keptHeaderIds
     * @param array<int, int> $duplicateHeaderMap
     * @param array<string, bool> $seenDetailKeys
     * @param array<int, array<int, array<string, mixed>>> $candidateRowsByHeader
     * @param array<int, array<int, MahasiswaPembayaranDetailSourceRow>> $candidateSourceRowsByHeader
     * @param array<int, int> $detailTotalsByHeader
     */
    private function processDetailChunk(
        array $rows,
        CopyMahasiswaPembayaranResult $result,
        array $keptHeaderIds,
        array $duplicateHeaderMap,
        array &$seenDetailKeys,
        array &$candidateRowsByHeader,
        array &$candidateSourceRowsByHeader,
        array &$detailTotalsByHeader,
    ): void {
        $komponenIds = [];
        $detailIds = [];

        foreach ($rows as $row) {
            $detailIds[] = $row->id;

            if ($row->idKomponenBiaya !== null) {
                $komponenIds[] = $row->idKomponenBiaya;
            }
        }

        $existingKomponen = $this->targetRepository->existingKomponenBiayaIds(array_values(array_unique($komponenIds)));
        $existingDetails = $this->targetRepository->existingDetailIds(array_values(array_unique($detailIds)));

        foreach ($rows as $row) {
            $finalHeaderId = $keptHeaderIds[$row->sourceHeaderId]
                ?? $duplicateHeaderMap[$row->sourceHeaderId]
                ?? null;

            if ($finalHeaderId === null) {
                $result->addDetailSkip('header_missing', $row);

                continue;
            }

            if ($row->invoiceKombiId === null) {
                $result->addDetailSkip('invoice_kombi_missing', $row);

                continue;
            }

            if ($row->mahasiswaBiayaKuliahId === null) {
                $result->addDetailSkip('mahasiswa_biaya_kuliah_missing', $row);

                continue;
            }

            if ($row->idKomponenBiaya === null || ! isset($existingKomponen[$row->idKomponenBiaya])) {
                $result->addDetailSkip('komponen_missing', $row);

                continue;
            }

            if ($row->jmlBayar < 0) {
                $result->addDetailSkip('negative_jml_bayar', $row);

                continue;
            }

            $detailKey = $finalHeaderId.'|'.$row->idKomponenBiaya;

            if (isset($seenDetailKeys[$detailKey])) {
                $result->addDetailSkip('duplicate_detail', $row);

                continue;
            }

            $seenDetailKeys[$detailKey] = true;
            $result->validDetailRows++;

            if (isset($existingDetails[$row->id])) {
                $result->existingDetailRows++;
                $result->skippedDetailRows++;
                $result->detailSkipBreakdown['existing_detail'] = ($result->detailSkipBreakdown['existing_detail'] ?? 0) + 1;

                continue;
            }

            $candidateRowsByHeader[$finalHeaderId][] = [
                'id' => $row->id,
                'id_mahasiswa_biaya_pembayaran' => $finalHeaderId,
                'id_komponen_biaya' => $row->idKomponenBiaya,
                'jml_bayar' => $row->jmlBayar,
                'created_at' => $row->createdAt,
                'updated_at' => $row->updatedAt,
                'deleted_at' => null,
            ];
            $candidateSourceRowsByHeader[$finalHeaderId][] = $row;
            $detailTotalsByHeader[$finalHeaderId] = ($detailTotalsByHeader[$finalHeaderId] ?? 0) + $row->jmlBayar;
        }
    }
}
