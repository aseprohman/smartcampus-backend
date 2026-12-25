<?php

namespace App\Modules\Akademik\Application\DTO\Penilaian;

final readonly class UpdateStudiTranskripNilaiData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}