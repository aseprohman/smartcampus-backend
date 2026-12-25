<?php

namespace App\Core\Application\Support\TahunAkademikNormalization;

interface TahunAkademikNormalizationRepositoryInterface
{
    /**
     * @return array<int, TahunAkademikRow>
     */
    public function getTahunAkademikRows(): array;

    public function countMappingRows(): int;

    public function clearMappingRows(): void;

    /**
     * @return array<int, TahunAkademikForeignKeyReference>
     */
    public function getForeignKeyReferences(): array;

    public function repointForeignKeyReference(TahunAkademikForeignKeyReference $reference, int $fromId, int $toId): int;

    public function resolveMergeConflictsForReference(TahunAkademikForeignKeyReference $reference, int $fromId, int $toId): int;

    /**
     * @param array<int, int> $ids
     */
    public function deleteTahunAkademikRows(array $ids): int;

    public function updateTahunAkademikId(int $fromId, int $toId): void;

    /**
     * @param array<int, array{
     *     id_tahun_akademik_old: int,
     *     id_tahun_akademik_new: int,
     *     tahun_1: int,
     *     tahun_2: int,
     *     jenis: string,
     *     is_merged_duplicate: bool,
     *     created_at: string,
     *     updated_at: string
     * }>
     */
    public function insertMappingRows(array $rows): int;

    public function resetSequence(): ?int;
}
