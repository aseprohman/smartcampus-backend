<?php

namespace App\Core\Application\Support\Scaffolding;

final readonly class CrudScaffoldResetOptions
{
    public function __construct(
        public string $module,
        public string $table,
        public string $route,
        public ?string $folder = null,
        public ?string $parent = null,
        public bool $dryRun = false,
        public bool $force = false,
        public ?string $connection = null,
    ) {}
}
