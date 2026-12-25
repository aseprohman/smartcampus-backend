<?php

namespace App\Modules\Akademik\Application\DTO\Dosen;

final readonly class CreateDosenMatkulData
{
    /**
     * @param list<int> $matkulIds
     */
    public function __construct(
        public int $dosenId,
        public array $matkulIds,
    ) {}
}
