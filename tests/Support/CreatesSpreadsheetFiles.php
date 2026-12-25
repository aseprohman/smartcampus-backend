<?php

namespace Tests\Support;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

trait CreatesSpreadsheetFiles
{
    /** @var list<string> */
    private array $spreadsheetTempFiles = [];

    /**
     * @param list<string> $headers
     * @param list<list<mixed>> $rows
     */
    protected function createSpreadsheetFile(array $headers, array $rows, string $sheetName = 'Sheet1'): string
    {
        $spreadsheet = new Spreadsheet();
        $worksheet = $spreadsheet->getActiveSheet();
        $worksheet->setTitle($sheetName);
        $worksheet->fromArray($headers, null, 'A1');

        $startRow = 2;

        foreach ($rows as $rowIndex => $row) {
            $worksheet->fromArray($row, null, 'A'.($startRow + $rowIndex));
        }

        $path = tempnam('/tmp', 'xls-importer-');

        if ($path === false) {
            throw new \RuntimeException('Unable to create temporary XLSX file.');
        }

        $xlsxPath = $path.'.xlsx';

        rename($path, $xlsxPath);

        $writer = new Xlsx($spreadsheet);
        $writer->save($xlsxPath);

        $this->spreadsheetTempFiles[] = $xlsxPath;

        return $xlsxPath;
    }

    protected function createNonSpreadsheetFile(string $extension, string $contents = 'invalid'): string
    {
        $path = tempnam('/tmp', 'xls-importer-invalid-');

        if ($path === false) {
            throw new \RuntimeException('Unable to create temporary invalid spreadsheet file.');
        }

        $targetPath = $path.'.'.$extension;

        rename($path, $targetPath);
        file_put_contents($targetPath, $contents);

        $this->spreadsheetTempFiles[] = $targetPath;

        return $targetPath;
    }

    protected function tearDownSpreadsheetFiles(): void
    {
        foreach ($this->spreadsheetTempFiles as $path) {
            if (file_exists($path)) {
                unlink($path);
            }
        }

        $this->spreadsheetTempFiles = [];
    }
}
