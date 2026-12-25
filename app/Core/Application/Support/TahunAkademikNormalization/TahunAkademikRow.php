<?php

namespace App\Core\Application\Support\TahunAkademikNormalization;

final readonly class TahunAkademikRow
{
    public function __construct(
        public int $id,
        public int $tahun1,
        public int $tahun2,
        public string $jenis,
    ) {}
}
