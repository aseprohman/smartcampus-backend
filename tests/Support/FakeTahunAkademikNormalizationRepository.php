<?php

namespace Tests\Support;

use App\Core\Application\Support\TahunAkademikNormalization\TahunAkademikForeignKeyReference;
use App\Core\Application\Support\TahunAkademikNormalization\TahunAkademikNormalizationRepositoryInterface;
use App\Core\Application\Support\TahunAkademikNormalization\TahunAkademikRow;
use RuntimeException;

final class FakeTahunAkademikNormalizationRepository implements TahunAkademikNormalizationRepositoryInterface
{
    /**
     * @param array<int, TahunAkademikRow> $rows
     * @param array<int, TahunAkademikForeignKeyReference> $references
     */
    public function __construct(
        private array $rows,
        private int $mappingRows = 0,
        private readonly array $references = [],
        private ?int $sequenceValue = null,
    ) {}

    /**
     * @var array<int, array{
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
    public array $insertedMappingRows = [];

    /**
     * @var array<int, array{schema_name: string, table_name: string, column_name: string, from_id: int, to_id: int}>
     */
    public array $repointOperations = [];

    /**
     * @var array<int, array{schema_name: string, table_name: string, column_name: string, from_id: int, to_id: int}>
     */
    public array $resolvedConflictOperations = [];

    /**
     * @var array<int, int>
     */
    public array $deletedIds = [];

    /**
     * @var array<int, array{from_id: int, to_id: int}>
     */
    public array $updatedIdOperations = [];

    public bool $mappingCleared = false;

    public bool $sequenceReset = false;

    public function getTahunAkademikRows(): array
    {
        return $this->rows;
    }

    public function countMappingRows(): int
    {
        return $this->mappingRows;
    }

    public function clearMappingRows(): void
    {
        $this->mappingRows = 0;
        $this->mappingCleared = true;
        $this->insertedMappingRows = [];
    }

    public function getForeignKeyReferences(): array
    {
        return $this->references;
    }

    public function repointForeignKeyReference(TahunAkademikForeignKeyReference $reference, int $fromId, int $toId): int
    {
        $this->repointOperations[] = [
            'schema_name' => $reference->schemaName,
            'table_name' => $reference->tableName,
            'column_name' => $reference->columnName,
            'from_id' => $fromId,
            'to_id' => $toId,
        ];

        return 1;
    }

    public function resolveMergeConflictsForReference(TahunAkademikForeignKeyReference $reference, int $fromId, int $toId): int
    {
        $this->resolvedConflictOperations[] = [
            'schema_name' => $reference->schemaName,
            'table_name' => $reference->tableName,
            'column_name' => $reference->columnName,
            'from_id' => $fromId,
            'to_id' => $toId,
        ];

        return 0;
    }

    public function deleteTahunAkademikRows(array $ids): int
    {
        $deleted = 0;

        foreach ($ids as $id) {
            $index = $this->findRowIndexById($id);

            if ($index === null) {
                continue;
            }

            $this->deletedIds[] = $id;
            unset($this->rows[$index]);
            $deleted++;
        }

        $this->rows = array_values($this->rows);

        return $deleted;
    }

    public function updateTahunAkademikId(int $fromId, int $toId): void
    {
        $index = $this->findRowIndexById($fromId);

        if ($index === null) {
            throw new RuntimeException(sprintf('Row dengan id=%d tidak ditemukan.', $fromId));
        }

        $row = $this->rows[$index];
        $this->rows[$index] = new TahunAkademikRow($toId, $row->tahun1, $row->tahun2, $row->jenis);
        $this->updatedIdOperations[] = [
            'from_id' => $fromId,
            'to_id' => $toId,
        ];
    }

    public function insertMappingRows(array $rows): int
    {
        foreach ($rows as $row) {
            $this->insertedMappingRows[] = $row;
        }

        $this->mappingRows = count($rows);

        return count($rows);
    }

    public function resetSequence(): ?int
    {
        $this->sequenceReset = true;

        return $this->sequenceValue;
    }

    /**
     * @return array<int, TahunAkademikRow>
     */
    public function finalRows(): array
    {
        return $this->rows;
    }

    private function findRowIndexById(int $id): ?int
    {
        foreach ($this->rows as $index => $row) {
            if ($row->id === $id) {
                return $index;
            }
        }

        return null;
    }
}
