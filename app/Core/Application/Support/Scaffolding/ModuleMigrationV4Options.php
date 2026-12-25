<?php

namespace App\Core\Application\Support\Scaffolding;

final readonly class ModuleMigrationV4Options
{
    public function __construct(
        public string $module,
        public ?string $connection = null,
        public string $schema = 'public',
        public bool $force = false,
        public bool $dryRun = false,
    ) {}
}
