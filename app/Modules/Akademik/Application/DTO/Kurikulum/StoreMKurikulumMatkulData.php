<?php

namespace App\Modules\Akademik\Application\DTO\Kurikulum;

final readonly class StoreMKurikulumMatkulData
{
    /**
     * @param array<int, int> $idMatkul
     * @param array<string, mixed> $sharedAttributes
     */
    public function __construct(
        public array $idMatkul,
        public array $sharedAttributes = [],
    ) {}
}
