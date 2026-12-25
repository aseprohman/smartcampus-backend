<?php

namespace App\Core\Application\Support\Scaffolding;

final class CrudScaffoldResetResult
{
    /**
     * @param array<int, string> $deleted
     * @param array<int, string> $updated
     * @param array<int, string> $skipped
     * @param array<int, string> $planned
     */
    public function __construct(
        public array $deleted = [],
        public array $updated = [],
        public array $skipped = [],
        public array $planned = [],
    ) {}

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
