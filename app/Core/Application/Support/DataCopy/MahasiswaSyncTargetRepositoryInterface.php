<?php

namespace App\Core\Application\Support\DataCopy;

interface MahasiswaSyncTargetRepositoryInterface
{
    /**
     * @return array<string, array{nullable:bool}>
     */
    public function getColumnMetadata(string $table): array;

    /**
     * @return array<string, int>
     */
    public function getTahunMappingByLogicalKey(): array;

    /**
     * @param array<int, int|string> $ids
     * @return array<int|string, bool>
     */
    public function existingIds(string $table, array $ids): array;

    /**
     * @param array<int, int> $ids
     * @return array<int, int>
     */
    public function mahasiswaProdiByIds(array $ids): array;

    /**
     * @return array<string, int>
     */
    public function programKuliahIdsByLogicalKey(): array;

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    public function syncProgramKuliahRows(array $rows): int;

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param array<int, string> $matchColumns
     * @param array<int, string> $preserveColumns
     */
    public function syncRowsByNaturalKey(string $table, array $rows, array $matchColumns, array $preserveColumns = ['id']): int;

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    public function upsertRows(string $table, array $rows, array $uniqueBy = ['id'], ?array $updateColumns = null): int;

    public function resetSequence(string $table): ?int;
}
