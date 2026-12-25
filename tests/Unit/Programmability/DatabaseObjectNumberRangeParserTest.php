<?php

namespace Tests\Unit\Programmability;

use App\Core\Application\Support\Programmability\DatabaseObjectNumberRangeParser;
use RuntimeException;
use Tests\TestCase;

final class DatabaseObjectNumberRangeParserTest extends TestCase
{
    public function test_it_parses_single_numbers_and_ranges(): void
    {
        $parser = new DatabaseObjectNumberRangeParser();

        self::assertSame([1, 2, 5, 6, 7], $parser->parse('1,2,5-7'));
    }

    public function test_it_rejects_invalid_range_format(): void
    {
        $parser = new DatabaseObjectNumberRangeParser();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Format nomor [abc] tidak valid.');

        $parser->parse('abc');
    }
}
