<?php

namespace App\Modules\Akademik\Application\DTO\Kurikulum;

final readonly class CreateObeKategoriData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}