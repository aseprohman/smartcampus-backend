<?php

namespace App\Modules\Akademik\Application\DTO\Kurikulum;

final readonly class UpdateMKurikulumJeniData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}