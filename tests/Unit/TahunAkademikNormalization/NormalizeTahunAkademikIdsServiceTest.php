<?php

namespace Tests\Unit\TahunAkademikNormalization;

use App\Core\Application\Support\TahunAkademikNormalization\NormalizeTahunAkademikIdsOptions;
use App\Core\Application\Support\TahunAkademikNormalization\NormalizeTahunAkademikIdsService;
use App\Core\Application\Support\TahunAkademikNormalization\TahunAkademikForeignKeyReference;
use App\Core\Application\Support\TahunAkademikNormalization\TahunAkademikRow;
use RuntimeException;
use Tests\Support\FakeTahunAkademikNormalizationRepository;
use Tests\Support\FakeTransactionManager;
use Tests\TestCase;

final class NormalizeTahunAkademikIdsServiceTest extends TestCase
{
    public function test_it_normalizes_ids_merges_duplicates_and_records_mapping(): void
    {
        $repository = new FakeTahunAkademikNormalizationRepository(
            rows: [
                new TahunAkademikRow(5, 2025, 2026, 'GENAP'),
                new TahunAkademikRow(3, 2025, 2026, 'GANJIL'),
                new TahunAkademikRow(9, 2025, 2026, 'PENDEK'),
                new TahunAkademikRow(8, 2026, 2027, 'GENAP'),
                new TahunAkademikRow(7, 2026, 2027, 'GENAP'),
            ],
            references: [
                new TahunAkademikForeignKeyReference('public', 'mahasiswa_biaya_kuliah', 'id_tahun_akademik'),
                new TahunAkademikForeignKeyReference('public', 'program_kuliah', 'id_tahun_akademik'),
            ],
            sequenceValue: 4,
        );
        $service = new NormalizeTahunAkademikIdsService($repository, new FakeTransactionManager());

        $result = $service->execute(new NormalizeTahunAkademikIdsOptions());

        self::assertFalse($result->dryRun);
        self::assertSame(5, $result->sourceRows);
        self::assertSame(4, $result->uniqueLogicalPeriods);
        self::assertSame(1, $result->duplicateGroups);
        self::assertSame(1, $result->mergedDuplicateRows);
        self::assertSame(5, $result->mappingRowsWritten);
        self::assertSame(2, $result->repointedChildRows);
        self::assertSame(4, $result->sequenceValue);
        self::assertSame([8], $repository->deletedIds);
        self::assertCount(2, $repository->resolvedConflictOperations);
        self::assertCount(2, $repository->repointOperations);
        self::assertSame(
            [
                ['from_id' => 3, 'to_id' => -3],
                ['from_id' => 5, 'to_id' => -5],
                ['from_id' => 9, 'to_id' => -9],
                ['from_id' => 7, 'to_id' => -7],
                ['from_id' => -3, 'to_id' => 1],
                ['from_id' => -5, 'to_id' => 2],
                ['from_id' => -9, 'to_id' => 3],
                ['from_id' => -7, 'to_id' => 4],
            ],
            $repository->updatedIdOperations,
        );
        self::assertSame(
            [
                ['id_tahun_akademik_old' => 3, 'id_tahun_akademik_new' => 1, 'tahun_1' => 2025, 'tahun_2' => 2026, 'jenis' => 'GANJIL', 'is_merged_duplicate' => false],
                ['id_tahun_akademik_old' => 5, 'id_tahun_akademik_new' => 2, 'tahun_1' => 2025, 'tahun_2' => 2026, 'jenis' => 'GENAP', 'is_merged_duplicate' => false],
                ['id_tahun_akademik_old' => 9, 'id_tahun_akademik_new' => 3, 'tahun_1' => 2025, 'tahun_2' => 2026, 'jenis' => 'PENDEK', 'is_merged_duplicate' => false],
                ['id_tahun_akademik_old' => 7, 'id_tahun_akademik_new' => 4, 'tahun_1' => 2026, 'tahun_2' => 2027, 'jenis' => 'GENAP', 'is_merged_duplicate' => false],
                ['id_tahun_akademik_old' => 8, 'id_tahun_akademik_new' => 4, 'tahun_1' => 2026, 'tahun_2' => 2027, 'jenis' => 'GENAP', 'is_merged_duplicate' => true],
            ],
            $result->mappingRows,
        );
        $finalIds = array_map(static fn (TahunAkademikRow $row): int => $row->id, $repository->finalRows());
        sort($finalIds);
        self::assertSame([1, 2, 3, 4], $finalIds);
    }

    public function test_dry_run_does_not_mutate_repository(): void
    {
        $repository = new FakeTahunAkademikNormalizationRepository(
            rows: [
                new TahunAkademikRow(2, 2025, 2026, 'GENAP'),
                new TahunAkademikRow(1, 2025, 2026, 'GANJIL'),
            ],
            sequenceValue: 2,
        );
        $transactions = new FakeTransactionManager();
        $service = new NormalizeTahunAkademikIdsService($repository, $transactions);

        $result = $service->execute(new NormalizeTahunAkademikIdsOptions(dryRun: true));

        self::assertTrue($result->dryRun);
        self::assertSame(2, $result->mappingRowsWritten);
        self::assertNull($result->sequenceValue);
        self::assertSame([], $repository->updatedIdOperations);
        self::assertSame([], $repository->deletedIds);
        self::assertSame([], $repository->insertedMappingRows);
        self::assertFalse($repository->sequenceReset);
        self::assertSame(0, $transactions->runs);
    }

    public function test_it_fails_when_mapping_rows_already_exist_without_rebuild_option(): void
    {
        $service = new NormalizeTahunAkademikIdsService(
            new FakeTahunAkademikNormalizationRepository(
                rows: [new TahunAkademikRow(1, 2025, 2026, 'GANJIL')],
                mappingRows: 1,
            ),
            new FakeTransactionManager(),
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Target public.m_tahun_mapping harus kosong');

        $service->execute(new NormalizeTahunAkademikIdsOptions());
    }

    public function test_it_clears_existing_mapping_when_rebuild_mapping_is_enabled(): void
    {
        $repository = new FakeTahunAkademikNormalizationRepository(
            rows: [new TahunAkademikRow(1, 2025, 2026, 'GANJIL')],
            mappingRows: 10,
            sequenceValue: 1,
        );
        $service = new NormalizeTahunAkademikIdsService($repository, new FakeTransactionManager());

        $result = $service->execute(new NormalizeTahunAkademikIdsOptions(rebuildMapping: true));

        self::assertTrue($repository->mappingCleared);
        self::assertSame(1, $result->mappingRowsWritten);
        self::assertSame(1, $result->sequenceValue);
    }

    public function test_it_fails_when_jenis_is_invalid(): void
    {
        $service = new NormalizeTahunAkademikIdsService(
            new FakeTahunAkademikNormalizationRepository(
                rows: [new TahunAkademikRow(1, 2025, 2026, 'UNKNOWN')],
            ),
            new FakeTransactionManager(),
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Nilai jenis m_tahun_akademik tidak valid');

        $service->execute(new NormalizeTahunAkademikIdsOptions());
    }
}
