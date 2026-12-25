<?php

namespace App\Modules\Akademik\Application\DTO\Jadwal;

final readonly class CreateCpJadwalConfigRoomMatkulData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}