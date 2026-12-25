<?php

namespace App\Core\Application\Support\XlsImporter;

final readonly class SpreadsheetRow
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        public int $rowNumber,
        public array $data,
    ) {}
}
