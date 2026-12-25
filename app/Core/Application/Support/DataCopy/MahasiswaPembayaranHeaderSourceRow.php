<?php

namespace App\Core\Application\Support\DataCopy;

final readonly class MahasiswaPembayaranHeaderSourceRow
{
    /**
     * @param array<string, mixed>|null $logEdit
     */
    public function __construct(
        public int $id,
        public ?int $idMahasiswa,
        public ?string $nim,
        public ?string $tglBayar,
        public ?int $idMetodePembayaran,
        public ?string $caraBayar,
        public int $jmlBayar,
        public ?int $idPaymentVendor,
        public ?string $transactionId,
        public ?int $idPaymentOrder,
        public ?int $idTahunAkademik,
        public ?bool $isVerified,
        public ?bool $isVoucher,
        public ?array $logEdit,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {}
}
