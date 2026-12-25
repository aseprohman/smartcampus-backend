<?php

namespace App\Modules\Akademik\Application\DTO\KRS;

final readonly class CreateKrsMahasiswaMatkulData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}