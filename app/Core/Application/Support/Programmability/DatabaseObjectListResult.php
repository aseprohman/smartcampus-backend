<?php

namespace App\Core\Application\Support\Programmability;

final readonly class DatabaseObjectListResult
{
    public function __construct(
        public DatabaseObjectManifest $manifest,
        public string $textPath,
        public string $manifestPath,
    ) {}
}
