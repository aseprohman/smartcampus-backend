<?php

namespace App\Core\Application\Support\DataCopy;

final readonly class MahasiswaBiayaKuliahSourceRow
{
    /**
     * @param array<string, mixed>|null $logNotes
     */
    public function __construct(
        public int $id,
        public ?int $idMahasiswa,
        public ?string $nim,
        public int $idKomponenBiaya,
        public int $idTahunAkademik,
        public int $tagihan,
        public ?int $beasiswa,
        public ?int $pembayaran,
        public ?int $sisa,
        public ?bool $isLunas,
        public ?array $logNotes,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {}
}
