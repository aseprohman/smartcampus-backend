<?php

namespace App\Modules\Akademik\Application\DTO\Dosen;

final readonly class CloneDosenSetingSksData
{
    public function __construct(
        public int $sourceTahunAkademikId,
        public int $targetTahunAkademikId,
    ) {}
}
