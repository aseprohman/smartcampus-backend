<?php

namespace App\Modules\Akademik\Application\DTO\KRS;

final readonly class UpdateKrsMahasiswaData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}