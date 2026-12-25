<?php

namespace App\Core\Application\Support\DataCopy;

interface BeasiswaPenerimaTargetRepositoryInterface
{
    public function countExistingHeaderRows(): int;

    public function countExistingDetailRows(): int;

    public function countMahasiswaBiayaKuliahRows(): int;

    /**
     * @param array<int, string> $nims
     * @return array<string, int>
     */
    public function findMahasiswaAccountIdsByNim(array $nims): array;

    /**
     * @param array<int, int> $ids
     * @return array<int, bool>
     */
    public function existingBeasiswaIds(array $ids): array;

    /**
     * @param array<int, int> $ids
     * @return array<int, bool>
     */
    public function existingTahunAkademikIds(array $ids): array;

    /**
     * @param array<int, int> $ids
     * @return array<int, bool>
     */
    public function existingKomponenBiayaIds(array $ids): array;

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

