<?php

namespace App\Core\Application\Support\DataCopy;

interface MahasiswaBiayaKuliahTargetRepositoryInterface
{
    public function countExistingRows(): int;

    /**
     * @param array<int, string> $nims
     * @return array<string, int>
     */
    public function findMahasiswaAccountIdsByNim(array $nims): array;

    /**
     * @param array<int, int> $ids
     * @return array<int, bool>
     */
    public function existingKomponenBiayaIds(array $ids): array;

    /**
     * @param array<int, int> $ids
     * @return array<int, bool>
     */
    public function existingTahunAkademikIds(array $ids): array;

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    public function insertRows(array $rows): int;

    public function resetSequence(): ?int;
}
