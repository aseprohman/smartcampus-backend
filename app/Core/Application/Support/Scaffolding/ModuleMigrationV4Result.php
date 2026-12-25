<?php

namespace App\Core\Application\Support\Scaffolding;

final class ModuleMigrationV4Result
{
    /** @param list<string> $written @param list<string> $updated @param list<string> $skipped @param list<string> $planned */
    public function __construct(
        public array $written = [],
        public array $updated = [],
        public array $skipped = [],
        public array $planned = [],
        public int $tables = 0,
        public int $views = 0,
        public int $materializedViews = 0,
    ) {}
}
