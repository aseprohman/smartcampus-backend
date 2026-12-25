<?php

namespace App\Modules\Akademik\Application\DTO\Aktivitas;

final readonly class CreateMahasiswaAktivitasLogbookDokumentasiData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}