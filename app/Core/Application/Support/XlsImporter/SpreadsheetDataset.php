<?php

namespace App\Core\Application\Support\XlsImporter;

final readonly class SpreadsheetDataset
{
    /**
     * @param list<string> $headers
     * @param list<SpreadsheetRow> $rows
     */
    public function __construct(
        public array $headers,
        public array $rows,
    ) {}
}
