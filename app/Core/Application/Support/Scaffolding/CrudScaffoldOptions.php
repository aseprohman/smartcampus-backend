<?php

namespace App\Core\Application\Support\Scaffolding;

final readonly class CrudScaffoldOptions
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
        public bool $force = false,
        public bool $dryRun = false,
        public ?string $connection = null,
    ) {}
}
