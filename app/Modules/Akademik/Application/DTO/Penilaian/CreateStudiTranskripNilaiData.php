<?php

namespace App\Modules\Akademik\Application\DTO\Penilaian;

final readonly class CreateStudiTranskripNilaiData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}