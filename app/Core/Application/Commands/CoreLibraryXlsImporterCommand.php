<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\XlsImporter\XlsImportMappingParser;
use App\Core\Application\Support\XlsImporter\XlsImportRequest;
use App\Core\Application\Support\XlsImporter\XlsImporterService;
use Illuminate\Console\Command;
use RuntimeException;

final class CoreLibraryXlsImporterCommand extends Command
{
    protected $signature = 'core:library:xls-importer
        {filename : Path file XLS/XLSX, bisa relatif dari base_path}
        {arraymapping : JSON mapping kolom XLS ke field tabel}';

    protected $description = 'Reusable Core library untuk import XLS/XLSX ke satu atau lebih tabel.';

    public function __construct(
        private readonly XlsImporterService $importer,
        private readonly XlsImportMappingParser $mappingParser,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $mapping = $this->mappingParser->parse((string) $this->argument('arraymapping'));
            $result = $this->importer->import(new XlsImportRequest(
                filename: (string) $this->argument('filename'),
                mapping: $mapping,
            ));
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('XLS import completed.');
        $this->line(sprintf('file: %s', $result->filename));
        $this->line(sprintf('total rows: %d', $result->totalRows));
        $this->line(sprintf('successful rows: %d', $result->successfulRows));
        $this->line(sprintf('failed rows: %d', $result->failedRows));
        $this->line(sprintf('skipped rows: %d', $result->skippedRows));
        $this->line(sprintf('inserted rows: %d', $result->insertedRows));

        foreach ($result->tableInsertCounts as $tableName => $count) {
            $this->line(sprintf('table [%s]: %d', $tableName, $count));
        }

        foreach ($result->failures as $failure) {
            $this->line(sprintf(
                'failed row %d: %s',
                $failure->rowNumber,
                $failure->error,
            ));
        }

        return self::SUCCESS;
    }
}
