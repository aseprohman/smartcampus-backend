<?php

namespace App\Modules\Akademik\Application\DTO\Jadwal;

final readonly class CreateJadwalKelasMatkulRealisasiData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}