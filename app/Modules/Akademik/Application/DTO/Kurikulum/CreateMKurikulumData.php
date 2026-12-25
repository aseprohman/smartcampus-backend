<?php

namespace App\Modules\Akademik\Application\DTO\Kurikulum;

final readonly class CreateMKurikulumData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}