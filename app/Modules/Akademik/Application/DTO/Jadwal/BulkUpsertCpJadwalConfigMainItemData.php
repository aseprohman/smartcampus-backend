<?php

namespace App\Modules\Akademik\Application\DTO\Jadwal;

final readonly class BulkUpsertCpJadwalConfigMainItemData
{
    public function __construct(
        public int $id,
        public array $attributes = [],
    ) {}
}
