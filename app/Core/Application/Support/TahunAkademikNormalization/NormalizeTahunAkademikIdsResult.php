<?php

namespace App\Core\Application\Support\TahunAkademikNormalization;

final class NormalizeTahunAkademikIdsResult
{
    public bool $dryRun = false;

    public int $sourceRows = 0;

    public int $uniqueLogicalPeriods = 0;

    public int $duplicateGroups = 0;

    public int $mergedDuplicateRows = 0;

    public int $repointedChildRows = 0;

    public int $mappingRowsWritten = 0;

    public ?int $sequenceValue = null;

    /**
     * @var array<int, array{schema_name: string, table_name: string, column_name: string}>
     */
    public array $foreignKeyReferences = [];

    /**
     * @var array<int, array{
     *     id_tahun_akademik_old: int,
     *     id_tahun_akademik_new: int,
     *     tahun_1: int,
     *     tahun_2: int,
     *     jenis: string,
     *     is_merged_duplicate: bool
     * }>
     */
    public array $mappingRows = [];

    /**
     * @var array<int, array{
     *     id_tahun_akademik_old: int,
     *     id_tahun_akademik_new: int,
     *     tahun_1: int,
     *     tahun_2: int,
     *     jenis: string,
     *     is_merged_duplicate: bool
     * }>
     */
    public array $sampleMappings = [];
}
