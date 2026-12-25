<?php

namespace App\Modules\Akademik\Application\DTO\Aktivitas;

final readonly class CreateMahasiswaAktivitasLogbookData
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}
