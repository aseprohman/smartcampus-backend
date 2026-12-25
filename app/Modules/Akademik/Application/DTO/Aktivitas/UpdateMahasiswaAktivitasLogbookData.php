<?php

namespace App\Modules\Akademik\Application\DTO\Aktivitas;

final readonly class UpdateMahasiswaAktivitasLogbookData
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}
