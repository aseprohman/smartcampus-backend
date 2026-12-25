<?php

namespace App\Core\Application\Support\Scaffolding;

final readonly class StatusActionScaffoldOptions
{
    /**
     * @param array<int, string> $statuses
     */
    public function __construct(
        public string $module,
        public string $table,
        public array $statuses,
        public ?string $route = null,
        public ?string $folder = null,
        public ?string $parent = null,
        public ?string $connection = null,
        public bool $force = false,
        public bool $dryRun = false,
    ) {}
}
