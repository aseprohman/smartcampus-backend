<?php

namespace Tests\Support;

use App\Core\Application\Support\DataCopy\MahasiswaBiayaKuliahTargetRepositoryInterface;

final class FakeMahasiswaBiayaKuliahTargetRepository implements MahasiswaBiayaKuliahTargetRepositoryInterface
{
    /**
     * @param array<string, int> $mahasiswaAccountIdsByNim
     * @param array<int, bool> $existingKomponenIds
     * @param array<int, bool> $existingTahunIds
     */
    public function __construct(
        private int $existingRows = 0,
        private readonly array $mahasiswaAccountIdsByNim = [],
        private readonly array $existingKomponenIds = [],
        private readonly array $existingTahunIds = [],
        private ?int $sequenceValue = null,
    ) {}

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $insertedRows = [];

    public bool $sequenceReset = false;

    public function countExistingRows(): int
    {
        return $this->existingRows;
    }

    public function findMahasiswaAccountIdsByNim(array $nims): array
    {
        return array_intersect_key($this->mahasiswaAccountIdsByNim, array_flip($nims));
    }

    public function existingKomponenBiayaIds(array $ids): array
    {
        return array_intersect_key($this->existingKomponenIds, array_flip($ids));
    }

    public function existingTahunAkademikIds(array $ids): array
    {
        return array_intersect_key($this->existingTahunIds, array_flip($ids));
    }

    public function insertRows(array $rows): int
    {
        foreach ($rows as $row) {
            $this->insertedRows[] = $row;
        }

        return count($rows);
    }

    public function resetSequence(): ?int
    {
        $this->sequenceReset = true;

        return $this->sequenceValue;
    }
}
