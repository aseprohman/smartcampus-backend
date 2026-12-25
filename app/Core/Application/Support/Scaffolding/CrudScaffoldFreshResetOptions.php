<?php

namespace App\Core\Application\Support\Scaffolding;

final readonly class CrudScaffoldFreshResetOptions
{
    public function __construct(
        public bool $dryRun = false,
        public bool $force = false,
    ) {}
}
