<?php

namespace Tests\Support;

use App\Core\Application\Support\DataCopy\BeasiswaPenerimaTargetRepositoryInterface;

final class FakeBeasiswaPenerimaTargetRepository implements BeasiswaPenerimaTargetRepositoryInterface
{
    /**
     * @param array<string, int> $mahasiswaAccountIdsByNim
     * @param array<int, bool> $existingBeasiswaIds
     * @param array<int, bool> $existingTahunIds
     * @param array<int, bool> $existingKomponenIds
     */
    public function __construct(
        private int $existingHeaderRows = 0,
        private int $existingDetailRows = 0,
        private int $mahasiswaBiayaKuliahRows = 1,
        private readonly array $mahasiswaAccountIdsByNim = [],
        private readonly array $existingBeasiswaIds = [],
        private readonly array $existingTahunIds = [],
        private readonly array $existingKomponenIds = [],
        private readonly array $failingHeaderIds = [],
        private ?int $headerSequenceValue = null,
        private ?int $detailSequenceValue = null,
    ) {}

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $insertedHeaderRows = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $insertedDetailRows = [];

    public bool $headerSequenceReset = false;

    public bool $detailSequenceReset = false;

    public function countExistingHeaderRows(): int
    {
        return $this->existingHeaderRows;
    }

    public function countExistingDetailRows(): int
    {
        return $this->existingDetailRows;
    }

    public function countMahasiswaBiayaKuliahRows(): int
    {
        return $this->mahasiswaBiayaKuliahRows;
    }

    public function findMahasiswaAccountIdsByNim(array $nims): array
    {
        return array_intersect_key($this->mahasiswaAccountIdsByNim, array_flip($nims));
    }

    public function existingBeasiswaIds(array $ids): array
    {
        return array_intersect_key($this->existingBeasiswaIds, array_flip($ids));
    }

    public function existingTahunAkademikIds(array $ids): array
    {
        return array_intersect_key($this->existingTahunIds, array_flip($ids));
    }

    public function existingKomponenBiayaIds(array $ids): array
    {
        return array_intersect_key($this->existingKomponenIds, array_flip($ids));
    }

    public function insertHeaderRows(array $rows): int
    {
        foreach ($rows as $row) {
            if (in_array((int) $row['id'], $this->failingHeaderIds, true)) {
                throw new \RuntimeException('Simulated trigger allocation failure.');
            }

            $this->insertedHeaderRows[] = $row;
        }

        return count($rows);
    }

    public function insertDetailRows(array $rows): int
    {
        foreach ($rows as $row) {
            $this->insertedDetailRows[] = $row;
        }

        return count($rows);
    }

    public function resetHeaderSequence(): ?int
    {
        $this->headerSequenceReset = true;

        return $this->headerSequenceValue;
    }

    public function resetDetailSequence(): ?int
    {
        $this->detailSequenceReset = true;

        return $this->detailSequenceValue;
    }
}
