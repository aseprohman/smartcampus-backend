<?php

namespace App\Core\Infrastructure\XlsImporter;

use App\Core\Application\Support\XlsImporter\SpreadsheetDataset;
use App\Core\Application\Support\XlsImporter\SpreadsheetRow;
use App\Core\Domain\Contracts\XlsImporter\SpreadsheetReaderInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

final class PhpSpreadsheetReader implements SpreadsheetReaderInterface
{
    public function read(string $filename, ?string $sheetName = null, int $headerRow = 1): SpreadsheetDataset
    {
        try {
            $spreadsheet = IOFactory::load($filename);
        } catch (ReaderException $exception) {
            throw new RuntimeException(sprintf('File spreadsheet [%s] tidak valid: %s', $filename, $exception->getMessage()), 0, $exception);
        }

        $worksheet = $sheetName !== null
            ? $spreadsheet->getSheetByName($sheetName)
            : $spreadsheet->getActiveSheet();

        if (! $worksheet instanceof Worksheet) {
            throw new RuntimeException(sprintf('Sheet [%s] tidak ditemukan pada file [%s].', $sheetName, $filename));
        }

        $rows = $worksheet->toArray(null, true, true, true);
        $headerCells = $rows[$headerRow] ?? null;

        if (! is_array($headerCells)) {
            throw new RuntimeException(sprintf('Header row %d tidak ditemukan pada file [%s].', $headerRow, $filename));
        }

        $headersByColumn = [];
        $headers = [];

        foreach ($headerCells as $columnKey => $value) {
            $header = trim((string) $value);

            if ($header === '') {
                continue;
            }

            if (in_array($header, $headers, true)) {
                throw new RuntimeException(sprintf('Header kolom [%s] duplikat pada file [%s].', $header, $filename));
            }

            $headersByColumn[$columnKey] = $header;
            $headers[] = $header;
        }

        if ($headers === []) {
            throw new RuntimeException(sprintf('File [%s] tidak memiliki header kolom yang valid.', $filename));
        }

        $dataRows = [];

        foreach ($rows as $rowNumber => $rowCells) {
            if ($rowNumber <= $headerRow || ! is_array($rowCells)) {
                continue;
            }

            $rowData = [];

            foreach ($headersByColumn as $columnKey => $header) {
                $rowData[$header] = $rowCells[$columnKey] ?? null;
            }

            $dataRows[] = new SpreadsheetRow(
                rowNumber: (int) $rowNumber,
                data: $rowData,
            );
        }

        return new SpreadsheetDataset(
            headers: $headers,
            rows: $dataRows,
        );
    }
}
