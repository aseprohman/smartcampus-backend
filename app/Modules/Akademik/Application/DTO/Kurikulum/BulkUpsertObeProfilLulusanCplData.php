<?php

namespace App\Modules\Akademik\Application\DTO\Kurikulum;

final readonly class BulkUpsertObeProfilLulusanCplData
{
    /**
     * @param array<int, int> $idObeCpl
     */
    public function __construct(
        public int $idObeProfilLulusan,
        public array $idObeCpl,
    ) {}
}
