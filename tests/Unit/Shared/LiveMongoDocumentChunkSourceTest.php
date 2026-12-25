<?php

namespace Tests\Unit\Shared;

use App\Modules\Shared\Application\Services\LiveMongoDocumentChunkSource;
use App\Modules\Shared\Application\Services\TransientMongoDocumentChunkSourceException;
use MongoDB\Driver\Exception\ConnectionTimeoutException;
use Tests\TestCase;

final class LiveMongoDocumentChunkSourceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('documents.mongo_chunk_sync.mongo_retry_attempts', 3);
        config()->set('documents.mongo_chunk_sync.mongo_retry_backoff_ms', [1000, 2000, 4000]);
        config()->set('documents.mongo_chunk_sync.connection', 'mongodb');
    }

    public function test_it_retries_transient_failure_and_succeeds_on_second_attempt(): void
    {
        $state = (object) ['attempts' => 0];
        $pauses = [];
        $collection = new class($state)
        {
            public function __construct(
                private object $state,
            ) {}

            public function find(array $filter, array $options): array
            {
                $this->state->attempts++;

                if ($this->state->attempts === 1) {
                    throw new ConnectionTimeoutException('temporary timeout');
                }

                return [[
                    '_id' => '6a1d71c5b922e980ff6fba1a',
                    'document_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
                ]];
            }
        };

        $source = new LiveMongoDocumentChunkSource(
            collectionResolver: static fn (): object => $collection,
            pauseResolver: static function (int $milliseconds) use (&$pauses): void {
                $pauses[] = $milliseconds;
            },
        );

        $documents = $source->fetchAfter(null, 10);

        self::assertCount(1, $documents);
        self::assertSame('6a1d71c5b922e980ff6fba1a', $documents[0]['_id']);
        self::assertSame([1000], $pauses);
    }

    public function test_it_throws_concise_exception_after_all_retry_attempts_fail(): void
    {
        $pauses = [];
        $collection = new class
        {
            public function find(array $filter, array $options): array
            {
                throw new ConnectionTimeoutException('connection timeout calling hello on mongo-superapps-kampus:27017');
            }
        };

        $source = new LiveMongoDocumentChunkSource(
            collectionResolver: static fn (): object => $collection,
            pauseResolver: static function (int $milliseconds) use (&$pauses): void {
                $pauses[] = $milliseconds;
            },
        );

        try {
            $source->fetchAfter(null, 10);
            self::fail('Expected final transient Mongo exception.');
        } catch (TransientMongoDocumentChunkSourceException $exception) {
            self::assertStringContainsString('failed after 3 attempt', $exception->getMessage());
            self::assertStringContainsString('fetch_after', $exception->getMessage());
        }

        self::assertSame([1000, 2000], $pauses);
    }
}
