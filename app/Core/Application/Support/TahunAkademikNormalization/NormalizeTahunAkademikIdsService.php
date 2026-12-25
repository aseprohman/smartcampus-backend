<?php

namespace App\Core\Application\Support\TahunAkademikNormalization;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use Carbon\CarbonImmutable;
use RuntimeException;

final readonly class NormalizeTahunAkademikIdsService
{
    private const VALID_JENIS = ['GANJIL', 'GENAP', 'PENDEK'];

    public function __construct(
        private TahunAkademikNormalizationRepositoryInterface $repository,
        private TransactionManagerInterface $transactions,
    ) {}

    public function execute(NormalizeTahunAkademikIdsOptions $options): NormalizeTahunAkademikIdsResult
    {
        $rows = $this->repository->getTahunAkademikRows();
        $this->ensureValidJenisValues($rows);

        $mappingRows = $this->repository->countMappingRows();

        if ($mappingRows > 0 && ! $options->rebuildMapping && ! $options->force) {
            throw new RuntimeException('Target public.m_tahun_mapping harus kosong sebelum normalisasi dijalankan. Gunakan --rebuild-mapping untuk membuat ulang mapping.');
        }

        $references = $this->repository->getForeignKeyReferences();
        $plan = $this->buildPlan($rows);

        $result = new NormalizeTahunAkademikIdsResult();
        $result->dryRun = $options->dryRun;
        $result->sourceRows = count($rows);
        $result->uniqueLogicalPeriods = count($plan['canonical_rows']);
        $result->duplicateGroups = $plan['duplicate_groups'];
        $result->mergedDuplicateRows = count($plan['duplicate_rows']);
        $result->mappingRowsWritten = count($plan['mapping_rows']);
        $result->foreignKeyReferences = array_map(
            static fn (TahunAkademikForeignKeyReference $reference): array => [
                'schema_name' => $reference->schemaName,
                'table_name' => $reference->tableName,
                'column_name' => $reference->columnName,
            ],
            $references,
        );
        $result->mappingRows = array_map(
            static fn (array $row): array => [
                'id_tahun_akademik_old' => $row['id_tahun_akademik_old'],
                'id_tahun_akademik_new' => $row['id_tahun_akademik_new'],
                'tahun_1' => $row['tahun_1'],
                'tahun_2' => $row['tahun_2'],
                'jenis' => $row['jenis'],
                'is_merged_duplicate' => $row['is_merged_duplicate'],
            ],
            $plan['mapping_rows'],
        );
        $result->sampleMappings = array_slice($result->mappingRows, 0, 10);

        if ($options->dryRun) {
            return $result;
        }

        $this->transactions->run(function () use ($options, $plan, $references, $result): void {
            if ($options->rebuildMapping || $options->force) {
                $this->repository->clearMappingRows();
            }

            foreach ($plan['duplicate_rows'] as $duplicateRow) {
                foreach ($references as $reference) {
                    $this->repository->resolveMergeConflictsForReference(
                        $reference,
                        $duplicateRow['duplicate_old_id'],
                        $duplicateRow['canonical_old_id'],
                    );
                    $result->repointedChildRows += $this->repository->repointForeignKeyReference(
                        $reference,
                        $duplicateRow['duplicate_old_id'],
                        $duplicateRow['canonical_old_id'],
                    );
                }
            }

            $this->repository->deleteTahunAkademikRows(array_column($plan['duplicate_rows'], 'duplicate_old_id'));
            $this->repository->insertMappingRows($plan['mapping_rows']);

            // Move all surviving parent IDs to a temporary negative range first to avoid PK collisions.
            foreach ($plan['canonical_rows'] as $canonicalRow) {
                $this->repository->updateTahunAkademikId($canonicalRow['old_id'], -1 * $canonicalRow['old_id']);
            }

            foreach ($plan['canonical_rows'] as $canonicalRow) {
                $this->repository->updateTahunAkademikId(-1 * $canonicalRow['old_id'], $canonicalRow['new_id']);
            }

            $result->sequenceValue = $this->repository->resetSequence();
        });

        return $result;
    }

    /**
     * @param array<int, TahunAkademikRow> $rows
     * @return array{
     *     canonical_rows: array<int, array{old_id: int, new_id: int, tahun_1: int, tahun_2: int, jenis: string}>,
     *     duplicate_rows: array<int, array{duplicate_old_id: int, canonical_old_id: int}>,
     *     duplicate_groups: int,
     *     mapping_rows: array<int, array{
     *         id_tahun_akademik_old: int,
     *         id_tahun_akademik_new: int,
     *         tahun_1: int,
     *         tahun_2: int,
     *         jenis: string,
     *         is_merged_duplicate: bool,
     *         created_at: string,
     *         updated_at: string
     *     }>
     * }
     */
    private function buildPlan(array $rows): array
    {
        $groups = [];

        foreach ($rows as $row) {
            $groups[$this->logicalKey($row)][] = $row;
        }

        $groupedRows = [];
        $duplicateGroups = 0;

        foreach ($groups as $groupRows) {
            usort($groupRows, static fn (TahunAkademikRow $left, TahunAkademikRow $right): int => $left->id <=> $right->id);

            if (count($groupRows) > 1) {
                $duplicateGroups++;
            }

            $groupedRows[] = [
                'canonical' => $groupRows[0],
                'rows' => $groupRows,
            ];
        }

        usort($groupedRows, function (array $left, array $right): int {
            /** @var TahunAkademikRow $leftCanonical */
            $leftCanonical = $left['canonical'];
            /** @var TahunAkademikRow $rightCanonical */
            $rightCanonical = $right['canonical'];

            $tahunComparison = $leftCanonical->tahun1 <=> $rightCanonical->tahun1;

            if ($tahunComparison !== 0) {
                return $tahunComparison;
            }

            $jenisComparison = $this->jenisRank($leftCanonical->jenis) <=> $this->jenisRank($rightCanonical->jenis);

            if ($jenisComparison !== 0) {
                return $jenisComparison;
            }

            $tahunDuaComparison = $leftCanonical->tahun2 <=> $rightCanonical->tahun2;

            if ($tahunDuaComparison !== 0) {
                return $tahunDuaComparison;
            }

            return $leftCanonical->id <=> $rightCanonical->id;
        });

        $timestamp = CarbonImmutable::now()->toDateTimeString();
        $canonicalRows = [];
        $duplicateRows = [];
        $mappingRows = [];
        $newId = 1;

        foreach ($groupedRows as $group) {
            /** @var TahunAkademikRow $canonical */
            $canonical = $group['canonical'];
            /** @var array<int, TahunAkademikRow> $groupRows */
            $groupRows = $group['rows'];

            $canonicalRows[] = [
                'old_id' => $canonical->id,
                'new_id' => $newId,
                'tahun_1' => $canonical->tahun1,
                'tahun_2' => $canonical->tahun2,
                'jenis' => $canonical->jenis,
            ];

            foreach ($groupRows as $row) {
                $mappingRows[] = [
                    'id_tahun_akademik_old' => $row->id,
                    'id_tahun_akademik_new' => $newId,
                    'tahun_1' => $canonical->tahun1,
                    'tahun_2' => $canonical->tahun2,
                    'jenis' => $canonical->jenis,
                    'is_merged_duplicate' => $row->id !== $canonical->id,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];

                if ($row->id !== $canonical->id) {
                    $duplicateRows[] = [
                        'duplicate_old_id' => $row->id,
                        'canonical_old_id' => $canonical->id,
                    ];
                }
            }

            $newId++;
        }

        return [
            'canonical_rows' => $canonicalRows,
            'duplicate_rows' => $duplicateRows,
            'duplicate_groups' => $duplicateGroups,
            'mapping_rows' => $mappingRows,
        ];
    }

    /**
     * @param array<int, TahunAkademikRow> $rows
     */
    private function ensureValidJenisValues(array $rows): void
    {
        foreach ($rows as $row) {
            if (! in_array($row->jenis, self::VALID_JENIS, true)) {
                throw new RuntimeException(sprintf(
                    'Nilai jenis m_tahun_akademik tidak valid untuk id=%d: %s.',
                    $row->id,
                    $row->jenis,
                ));
            }
        }
    }

    private function logicalKey(TahunAkademikRow $row): string
    {
        return implode('|', [$row->tahun1, $row->tahun2, $row->jenis]);
    }

    private function jenisRank(string $jenis): int
    {
        return match ($jenis) {
            'GANJIL' => 1,
            'GENAP' => 2,
            'PENDEK' => 3,
            default => 99,
        };
    }
}
