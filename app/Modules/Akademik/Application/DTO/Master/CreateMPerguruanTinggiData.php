<?php

namespace App\Modules\Akademik\Application\DTO\Master;

final readonly class CreateMPerguruanTinggiData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}