<?php

namespace Tests\Support;

use App\Core\Application\Support\DataCopy\MahasiswaSyncTargetRepositoryInterface;

final class FakeMahasiswaSyncTargetRepository implements MahasiswaSyncTargetRepositoryInterface
{
    /**
     * @param array<string, array<string, array{nullable:bool}>> $columnsByTable
     * @param array<string, int> $tahunMappings
     * @param array<string, array<int|string, bool>> $existingIdsByTable
     * @param array<int, int> $mahasiswaProdiById
     * @param array<string, int> $programKuliahByLogicalKey
     */
    public function __construct(
        private readonly array $columnsByTable = [],
        private readonly array $tahunMappings = [],
        private array $existingIdsByTable = [],
        private array $mahasiswaProdiById = [],
        private array $programKuliahByLogicalKey = [],
    ) {}

    /**
     * @var array<string, array<int, array<string, mixed>>>
     */
    public array $upsertedRowsByTable = [];

    public function getColumnMetadata(string $table): array
    {
        return $this->columnsByTable[$table] ?? [];
    }

    public function getTahunMappingByLogicalKey(): array
    {
        return $this->tahunMappings;
    }

    public function existingIds(string $table, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return array_intersect_key($this->existingIdsByTable[$table] ?? [], array_flip($ids));
    }

    public function mahasiswaProdiByIds(array $ids): array
    {
        return array_intersect_key($this->mahasiswaProdiById, array_flip($ids));
    }

    public function programKuliahIdsByLogicalKey(): array
    {
        return $this->programKuliahByLogicalKey;
    }

    public function syncProgramKuliahRows(array $rows): int
    {
        $nextId = $this->nextProgramKuliahId();

        foreach ($rows as $row) {
            $logicalKey = sprintf(
                '%d|%d|%d',
                (int) $row['id_prodi'],
                (int) $row['id_tahun_akademik'],
                (int) $row['id_prodi_kelas'],
            );

            $id = $this->programKuliahByLogicalKey[$logicalKey] ?? $nextId++;
            $row['id'] = $id;
            $this->programKuliahByLogicalKey[$logicalKey] = $id;
            $this->existingIdsByTable['program_kuliah'][$id] = true;
            $this->upsertedRowsByTable['program_kuliah'][] = $row;
        }

        return count($rows);
    }

    public function syncRowsByNaturalKey(string $table, array $rows, array $matchColumns, array $preserveColumns = ['id']): int
    {
        $this->upsertedRowsByTable[$table] = array_merge($this->upsertedRowsByTable[$table] ?? [], $rows);

        foreach ($rows as $row) {
            if (isset($row['id'])) {
                $this->existingIdsByTable[$table][$row['id']] = true;
            }
        }

        return count($rows);
    }

    public function upsertRows(string $table, array $rows, array $uniqueBy = ['id'], ?array $updateColumns = null): int
    {
        $this->upsertedRowsByTable[$table] = array_merge($this->upsertedRowsByTable[$table] ?? [], $rows);

        foreach ($rows as $row) {
            if (isset($row['id'])) {
                $this->existingIdsByTable[$table][$row['id']] = true;
            }

            if ($table === 'mahasiswa' && isset($row['id'], $row['id_prodi'])) {
                $this->mahasiswaProdiById[(int) $row['id']] = (int) $row['id_prodi'];
            }

            if ($table === 'program_kuliah' && isset($row['id'], $row['id_prodi'], $row['id_tahun_akademik'], $row['id_prodi_kelas'])) {
                $this->programKuliahByLogicalKey[sprintf(
                    '%d|%d|%d',
                    (int) $row['id_prodi'],
                    (int) $row['id_tahun_akademik'],
                    (int) $row['id_prodi_kelas'],
                )] = (int) $row['id'];
            }
        }

        return count($rows);
    }

    private function nextProgramKuliahId(): int
    {
        if ($this->programKuliahByLogicalKey === []) {
            return 1;
        }

        return max($this->programKuliahByLogicalKey) + 1;
    }

    public function resetSequence(string $table): ?int
    {
        $rows = $this->upsertedRowsByTable[$table] ?? [];

        if ($rows === []) {
            return null;
        }

        return (int) max(array_map(static fn (array $row): int => (int) ($row['id'] ?? 0), $rows));
    }
}
