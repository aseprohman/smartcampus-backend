<?php

namespace App\Modules\Akademik\Application\DTO\Jadwal;

final readonly class BulkUpsertCpJadwalConfigRoomMatkulItemData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public ?string $id = null,
        public array $attributes = [],
    ) {}
}