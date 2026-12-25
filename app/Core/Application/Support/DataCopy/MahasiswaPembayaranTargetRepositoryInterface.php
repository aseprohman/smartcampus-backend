<?php

namespace App\Core\Application\Support\DataCopy;

interface MahasiswaPembayaranTargetRepositoryInterface
{
    public function countExistingHeaderRows(): int;

    public function countExistingDetailRows(): int;

    public function countMahasiswaBiayaKuliahRows(): int;

    /**
     * @param array<int, int> $ids
     * @return array<int, bool>
     */
    public function existingHeaderIds(array $ids): array;

    /**
     * @param array<int, int> $ids
     * @return array<int, bool>
     */
    public function existingDetailIds(array $ids): array;

    /**
     * @param array<int, string> $nims
     * @return array<string, int>
     */
    public function findMahasiswaAccountIdsByNim(array $nims): array;

    /**
     * @param array<int, int> $ids
     * @return array<int, bool>
     */
    public function existingMetodePembayaranIds(array $ids): array;

    /**
     * @param array<int, int> $ids
     * @return array<int, bool>
     */
    public function existingPaymentVendorIds(array $ids): array;

    /**
     * @param array<int, int> $ids
     * @return array<int, int>
     */
    public function mapTahunAkademikIds(array $ids): array;

    /**
     * @param array<int, int> $ids
     * @return array<int, bool>
     */
    public function existingKomponenBiayaIds(array $ids): array;

    public function ensurePlaceholderMetodePembayaran(int $id, string $label): void;

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    public function insertHeaderRows(array $rows): int;

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    public function insertDetailRows(array $rows): int;

    public function resetHeaderSequence(): ?int;

    public function resetDetailSequence(): ?int;
}
