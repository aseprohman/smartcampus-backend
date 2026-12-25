<?php

namespace App\Modules\Akademik\Application\DTO\Aktivitas;

final readonly class UpdateMahasiswaAktivitasPembimbingData
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}
