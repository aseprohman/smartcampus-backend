<?php

namespace App\Core\Application\Support\DataCopy;

final readonly class MahasiswaPembayaranDetailSourceRow
{
    public function __construct(
        public int $id,
        public int $sourceHeaderId,
        public ?int $invoiceKombiId,
        public ?int $mahasiswaBiayaKuliahId,
        public ?int $idKomponenBiaya,
        public int $jmlBayar,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {}
}
