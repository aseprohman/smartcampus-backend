<?php

namespace App\Modules\Akademik\Application\DTO\Master;

final readonly class BulkUpsertMProdiAllItemData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public ?string $id = null,
        public array $attributes = [],
    ) {}
}