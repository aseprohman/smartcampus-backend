<?php

namespace App\Modules\Akademik\Application\DTO\Perwalian;

final readonly class BulkUpsertDosenPerwalianItemData
{
    /**
     * @param list<int> $mahasiswaIds
     */
    public function __construct(
        public int $dosenId,
        public array $mahasiswaIds,
        public ?int $tahunAkademikId = null,
    ) {}
}
