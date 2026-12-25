<?php

namespace App\Core\Application\Support\Scaffolding;

final readonly class CrudScaffoldV2Options
{
    /**
     * @param array<int, string> $tables
     */
    public function __construct(
        public string $module,
        public array $tables,
        public string $mode = 'auto',
        public bool $validationEnabled = true,
        public bool $bulkEnabled = true,
        public bool $subresourceEnabled = false,
        public ?string $parent = null,
        public bool $force = false,
        public bool $dryRun = false,
        public ?string $connection = null,
    ) {}
}
