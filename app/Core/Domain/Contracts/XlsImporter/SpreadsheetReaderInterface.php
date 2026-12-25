<?php

namespace App\Core\Domain\Contracts\XlsImporter;

use App\Core\Application\Support\XlsImporter\SpreadsheetDataset;

interface SpreadsheetReaderInterface
{
    public function read(string $filename, ?string $sheetName = null, int $headerRow = 1): SpreadsheetDataset;
}
