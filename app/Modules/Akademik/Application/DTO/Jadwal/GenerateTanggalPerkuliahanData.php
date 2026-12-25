<?php

namespace App\Modules\Akademik\Application\DTO\Jadwal;

final readonly class GenerateTanggalPerkuliahanData
{
    public function __construct(
        public ?int $jadwalId,
        public ?int $prodiId,
        public ?int $tahunAkademikId,
        public ?int $prodiKelasId = null,
    ) {}
}
