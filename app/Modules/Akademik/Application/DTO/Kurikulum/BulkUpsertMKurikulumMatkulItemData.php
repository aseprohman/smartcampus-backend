<?php

namespace App\Modules\Akademik\Application\DTO\Kurikulum;

final readonly class BulkUpsertMKurikulumMatkulItemData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public ?string $id = null,
        public array $attributes = [],
    ) {}
}