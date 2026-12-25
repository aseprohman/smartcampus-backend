<?php

namespace App\Core\Application\Support\Scaffolding;

final class CrudScaffoldFreshResetResult
{
    /**
     * @param array<int, string> $deletedModules
     * @param array<int, string> $plannedModules
     * @param array<int, string> $deleted
     * @param array<int, string> $updated
     * @param array<int, string> $skipped
     * @param array<int, string> $planned
     */
    public function __construct(
        public ?string $backupZipPath = null,
        public array $deletedModules = [],
        public array $plannedModules = [],
        public array $deleted = [],
        public array $updated = [],
        public array $skipped = [],
        public array $planned = [],
    ) {}

    public function addDeletedModule(string $module): void
    {
        $this->deletedModules[] = $module;
    }

    public function addPlannedModule(string $module): void
    {
        $this->plannedModules[] = $module;
    }

    public function addDeleted(string $path): void
    {
        $this->deleted[] = $path;
    }

    public function addUpdated(string $path): void
    {
        $this->updated[] = $path;
    }

    public function addSkipped(string $path): void
    {
        $this->skipped[] = $path;
    }

    public function addPlanned(string $path): void
    {
        $this->planned[] = $path;
    }
}
