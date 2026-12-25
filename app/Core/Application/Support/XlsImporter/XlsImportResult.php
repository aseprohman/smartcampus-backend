<?php

namespace App\Core\Application\Support\XlsImporter;

final readonly class XlsImportResult
{
    /**
     * @param array<string, int> $tableInsertCounts
     * @param list<XlsImportFailure> $failures
     */
    public function __construct(
        public string $filename,
        public int $totalRows,
        public int $successfulRows,
        public int $failedRows,
        public int $skippedRows,
        public int $insertedRows,
        public array $tableInsertCounts,
        public array $failures,
    ) {}
}
