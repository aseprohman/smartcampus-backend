<?php

namespace App\Core\Application\Support\DataCopy;

final readonly class BeasiswaPenerimaDetailSourceRow
{
    public function __construct(
        public int $id,
        public ?int $idBeasiswa,
        public ?int $idKomponenBiaya,
        public ?int $idTahunAkademik,
        public ?int $idMahasiswa,
        public ?string $nim,
        public ?int $jmlBeasiswa,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {}
}

