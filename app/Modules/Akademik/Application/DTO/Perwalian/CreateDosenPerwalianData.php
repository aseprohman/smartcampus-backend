<?php

namespace App\Modules\Akademik\Application\DTO\Perwalian;

final readonly class CreateDosenPerwalianData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}