<?php

namespace Tests\Support;

use App\Core\Application\Support\DataCopy\MahasiswaPembayaranTargetRepositoryInterface;

final class FakeMahasiswaPembayaranTargetRepository implements MahasiswaPembayaranTargetRepositoryInterface
{
    /**
     * @param array<string, int> $mahasiswaAccountIdsByNim
     * @param array<int, bool> $existingMetodeIds
     * @param array<int, bool> $existingVendorIds
     * @param array<int, int> $tahunIdMappings
     * @param array<int, bool> $existingKomponenIds
     */
    public function __construct(
        private int $existingHeaderRows = 0,
        private int $existingDetailRows = 0,
        private int $mahasiswaBiayaKuliahRows = 1,
        private readonly array $mahasiswaAccountIdsByNim = [],
        private readonly array $existingMetodeIds = [],
        private readonly array $existingVendorIds = [],
        private readonly array $tahunIdMappings = [],
        private readonly array $existingKomponenIds = [],
        private readonly array $existingHeaderIds = [],
        private readonly array $existingDetailIds = [],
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

    public array $ensuredPlaceholderMetode = [];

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

    public function existingHeaderIds(array $ids): array
    {
        return array_intersect_key($this->existingHeaderIds, array_flip($ids));
    }

    public function existingDetailIds(array $ids): array
    {
        return array_intersect_key($this->existingDetailIds, array_flip($ids));
    }

    public function findMahasiswaAccountIdsByNim(array $nims): array
    {
        return array_intersect_key($this->mahasiswaAccountIdsByNim, array_flip($nims));
    }

    public function existingMetodePembayaranIds(array $ids): array
    {
        return array_intersect_key($this->existingMetodeIds, array_flip($ids));
    }

    public function existingPaymentVendorIds(array $ids): array
    {
        return array_intersect_key($this->existingVendorIds, array_flip($ids));
    }

    public function mapTahunAkademikIds(array $ids): array
    {
        return array_intersect_key($this->tahunIdMappings, array_flip($ids));
    }

    public function existingKomponenBiayaIds(array $ids): array
    {
        return array_intersect_key($this->existingKomponenIds, array_flip($ids));
    }

    public function ensurePlaceholderMetodePembayaran(int $id, string $label): void
    {
        $this->ensuredPlaceholderMetode = [
            'id' => $id,
            'label' => $label,
        ];
    }

    public function insertHeaderRows(array $rows): int
    {
        foreach ($rows as $row) {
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
