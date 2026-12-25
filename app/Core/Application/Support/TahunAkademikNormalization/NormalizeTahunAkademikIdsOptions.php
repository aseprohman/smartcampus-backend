<?php

namespace App\Core\Application\Support\TahunAkademikNormalization;

final readonly class NormalizeTahunAkademikIdsOptions
{
    public function __construct(
        public bool $dryRun = false,
        public bool $force = false,
        public bool $rebuildMapping = false,
    ) {}
}
