<?php

namespace Tests\Modules\Feeder\Unit;

use App\Modules\Feeder\Infrastructure\Database\MongoMigrations\FeederMongoDocumentMapper;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class FeederMongoDocumentMapperTest extends TestCase
{
    public function test_it_preserves_source_columns_and_adds_a_stable_source_marker(): void
    {
        $result = (new FeederMongoDocumentMapper)->map('feeder_mapper', [
            '__feeder_source_row_id' => '(0,12)',
            'id' => 12,
            'payload' => '{"key":"value"}',
        ]);

        self::assertSame(['_id' => 'feeder:feeder_mapper:(0,12)'], $result['filter']);
        self::assertSame(12, $result['document']['id']);
        self::assertSame('{"key":"value"}', $result['document']['payload']);
        self::assertSame([
            'source_table' => 'feeder_mapper',
            'source_row_id' => '(0,12)',
        ], $result['document']['_feeder']);
        self::assertArrayNotHasKey('__feeder_source_row_id', $result['document']);
    }

    public function test_it_rejects_a_row_without_a_postgresql_source_identifier(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new FeederMongoDocumentMapper)->map('feeder_mapper', ['id' => 12]);
    }
}
