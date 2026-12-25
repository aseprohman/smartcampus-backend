<?php

namespace App\Core\Application\Support\DataCopy;

final readonly class CopyMahasiswaBiayaKuliahOptions
{
    public function __construct(
        public string $sourceHost = 'pgdb',
        public int $sourcePort = 5432,
        public string $sourceDatabase = 'siakad_unfari',
        public string $sourceUsername = 'postgres',
        public string $sourcePassword = 'rahasia',
        public int $chunk = 1000,
        public bool $dryRun = false,
        public bool $force = false,
    ) {}
}
