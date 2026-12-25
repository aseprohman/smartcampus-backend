<?php

namespace App\Core\Application\Support\DataCopy;

final readonly class BeasiswaPenerimaHeaderSourceRow
{
    public function __construct(
        public int $id,
        public ?int $idBeasiswa,
        public ?int $idMahasiswa,
        public ?string $nim,
        public ?int $idTahunAkademik,
        public ?int $jmlBeasiswa,
        public ?int $nilaiNominal,
        public ?int $nilaiPersentase,
        public bool $isPersentase,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {}
}

