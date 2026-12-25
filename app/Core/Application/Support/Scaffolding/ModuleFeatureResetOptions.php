<?php

namespace App\Core\Application\Support\Scaffolding;

final readonly class ModuleFeatureResetOptions
{
    /**
     * @param array<int, string> $folderSegments
     */
    public function __construct(
        public string $module,
        public array $folderSegments,
        public bool $dryRun = false,
    ) {}
}
