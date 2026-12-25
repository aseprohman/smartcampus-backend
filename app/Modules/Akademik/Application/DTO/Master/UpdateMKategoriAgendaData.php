<?php

namespace App\Modules\Akademik\Application\DTO\Master;

final readonly class UpdateMKategoriAgendaData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}