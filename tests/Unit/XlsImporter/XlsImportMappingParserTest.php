<?php

namespace Tests\Unit\XlsImporter;

use App\Core\Application\Support\XlsImporter\XlsImportMappingParser;
use RuntimeException;
use Tests\TestCase;

final class XlsImportMappingParserTest extends TestCase
{
    public function test_it_parses_valid_json_mapping(): void
    {
        $parser = new XlsImportMappingParser();

        $mapping = $parser->parse('{"table":"import_mahasiswa","fields":{"nim":"NIM"}}');

        self::assertSame('import_mahasiswa', $mapping['table']);
        self::assertSame('NIM', $mapping['fields']['nim']);
    }

    public function test_it_rejects_invalid_json_mapping(): void
    {
        $parser = new XlsImportMappingParser();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('bukan JSON yang valid');

        $parser->parse('{invalid-json}');
    }
}
