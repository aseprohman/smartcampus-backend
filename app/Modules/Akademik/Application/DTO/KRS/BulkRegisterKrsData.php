<?php

namespace App\Modules\Akademik\Application\DTO\KRS;

final readonly class BulkRegisterKrsData
{
    /** @param list<int> $mahasiswaIds @param list<int> $jadwalKelasMatkulIds */
    public function __construct(
        public array $mahasiswaIds,
        public array $jadwalKelasMatkulIds,
    ) {}
}
