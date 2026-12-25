<?php

namespace App\Modules\Akademik\Application\DTO\Mahasiswa;

final readonly class CreateMahasiswaKelaData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}