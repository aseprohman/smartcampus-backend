<?php

namespace App\Modules\Akademik\Application\DTO\Penilaian;

final readonly class BulkUpsertMahasiswaKonversiNilaiItemData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public ?string $id = null,
        public array $attributes = [],
    ) {}
}