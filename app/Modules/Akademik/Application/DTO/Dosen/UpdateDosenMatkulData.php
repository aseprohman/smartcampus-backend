<?php

namespace App\Modules\Akademik\Application\DTO\Dosen;

final readonly class UpdateDosenMatkulData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}