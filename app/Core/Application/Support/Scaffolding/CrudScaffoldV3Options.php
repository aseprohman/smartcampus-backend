<?php

namespace App\Core\Application\Support\Scaffolding;

final readonly class CrudScaffoldV3Options
{
    /**
     * @param array<int, string> $tables
     * @param array<int, string> $actions
     * @param array<int, string> $statuses
     */
    public function __construct(
        public string $module,
        public array $tables,
        public string $mode = 'auto',
        public bool $validationEnabled = true,
        public bool $bulkEnabled = true,
        public ?string $parent = null,
        public ?string $route = null,
        public ?string $folder = null,
        public array $actions = [],
        public array $statuses = [],
        public bool $force = false,
        public bool $dryRun = false,
        public ?string $connection = null,
        public bool $tolerateMissingRelatedModels = false,
        public ?string $dependencyGenerationMode = null,
        public bool $allowNonInteractiveMissingDependencies = false,
    ) {}
}
