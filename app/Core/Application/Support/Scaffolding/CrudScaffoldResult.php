<?php

namespace App\Core\Application\Support\Scaffolding;

final class CrudScaffoldResult
{
    /**
     * @param array<int, string> $written
     * @param array<int, string> $updated
     * @param array<int, string> $skipped
     * @param array<int, string> $planned
     * @param array<int, array{source_table:string,relation_name:string,foreign_table:string,generation_mode:string}> $failedDependencies
     */
    public function __construct(
        public array $written = [],
        public array $updated = [],
        public array $skipped = [],
        public array $planned = [],
        public array $failedDependencies = [],
    ) {}

    public function addWritten(string $path): void
    {
        $this->written[] = $path;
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

    public function addFailedDependency(
        string $sourceTable,
        string $relationName,
        string $foreignTable,
        string $generationMode,
    ): void {
        $this->failedDependencies[] = [
            'source_table' => $sourceTable,
            'relation_name' => $relationName,
            'foreign_table' => $foreignTable,
            'generation_mode' => $generationMode,
        ];
    }

    /**
     * @return array<int, string>
     */
    public function uniqueFailedDependencyTables(): array
    {
        $tables = [];
        $seen = [];

        foreach ($this->failedDependencies as $dependency) {
            $table = trim((string) ($dependency['foreign_table'] ?? ''));

            if ($table === '' || isset($seen[$table])) {
                continue;
            }

            $seen[$table] = true;
            $tables[] = $table;
        }

        return $tables;
    }
}
