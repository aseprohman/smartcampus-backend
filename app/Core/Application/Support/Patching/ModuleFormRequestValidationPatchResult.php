<?php

namespace App\Core\Application\Support\Patching;

final class ModuleFormRequestValidationPatchResult
{
    /**
     * @param array<int, string> $written
     * @param array<int, string> $planned
     * @param array<int, string> $skipped
     */
    public function __construct(
        public array $written = [],
        public array $planned = [],
        public array $skipped = [],
    ) {}

    public function addWritten(string $path): void
    {
        $this->written[] = $path;
    }

    public function addPlanned(string $path): void
    {
        $this->planned[] = $path;
    }

    public function addSkipped(string $path): void
    {
        $this->skipped[] = $path;
    }
}
