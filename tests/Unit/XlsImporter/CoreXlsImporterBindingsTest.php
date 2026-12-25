<?php

namespace Tests\Unit\XlsImporter;

use App\Core\Application\Support\XlsImporter\XlsImporterService;
use App\Core\Domain\Contracts\XlsImporter\SpreadsheetReaderInterface;
use App\Core\Infrastructure\XlsImporter\PhpSpreadsheetReader;
use Tests\TestCase;

final class CoreXlsImporterBindingsTest extends TestCase
{
    public function test_core_xls_importer_dependencies_are_resolvable(): void
    {
        self::assertInstanceOf(
            XlsImporterService::class,
            $this->app->make(XlsImporterService::class)
        );

        self::assertInstanceOf(
            PhpSpreadsheetReader::class,
            $this->app->make(SpreadsheetReaderInterface::class)
        );
    }
}
