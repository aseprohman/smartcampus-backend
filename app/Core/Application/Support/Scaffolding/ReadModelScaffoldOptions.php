<?php

namespace App\Core\Application\Support\Scaffolding;

final readonly class ReadModelScaffoldOptions
{
    public function __construct(
        public string $module,
        public string $table,
        public string $route,
        public string $folder,
        public string $file,
        public string $mode = 'auto',
        public bool $force = false,
        public bool $replace = false,
        public bool $dryRun = false,
        public ?string $connection = null,
    ) {}
}
