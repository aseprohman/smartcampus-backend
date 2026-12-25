<?php

namespace App\Core\Application\Support\Programmability;

final readonly class DatabaseObjectMigrationResult
{
    /**
     * @param array<int, int> $selectedNumbers
     * @param array<int, int> $autoIncludedNumbers
     * @param array<int, string> $writtenPaths
     * @param array<int, string> $plannedPaths
     */
    public function __construct(
        public array $selectedNumbers,
        public array $autoIncludedNumbers,
        public array $writtenPaths,
        public array $plannedPaths,
    ) {}
}
