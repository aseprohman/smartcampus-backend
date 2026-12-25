<?php

namespace App\Modules\Akademik\Application\DTO\Jadwal;

final readonly class CreateJadwalKelasMatkulData
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<int>|null  $dosenIds
     */
    public function __construct(
        public array $attributes = [],
        public ?array $dosenIds = null,
    ) {}
}
