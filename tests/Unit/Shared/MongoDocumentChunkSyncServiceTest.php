<?php

namespace Tests\Unit\Shared;

use App\Modules\Shared\Application\Services\MongoDocumentChunkSyncService;
use App\Modules\Shared\Application\Services\TransientMongoDocumentChunkSourceException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Support\FakeDocumentChunkMongoSource;
use Tests\Support\SharedMongoChunkSyncDatabase;
use Tests\TestCase;

final class MongoDocumentChunkSyncServiceTest extends TestCase
{
    use SharedMongoChunkSyncDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSharedMongoChunkSyncDatabase();
        config()->set('documents.mongo_chunk_sync.batch', 100);
        config()->set('documents.mongo_chunk_sync.cursor_cache_key', 'tests:shared:documents:mongo-chunk-sync:cursor');
        config()->set('documents.mongo_chunk_sync.retry_backlog_cache_key', 'tests:shared:documents:mongo-chunk-sync:retry-backlog');
        config()->set('documents.mongo_chunk_sync.lock_cache_key', 'tests:shared:documents:mongo-chunk-sync:lock');
        Cache::flush();
    }

    protected function tearDown(): void
    {
        $this->tearDownSharedMongoChunkSyncDatabase();

        parent::tearDown();
    }

    public function test_it_maps_document_id_to_file_and_inserts_pgvector_embedding(): void
    {
        DB::table('file')->insert([
            'id' => 1,
            'file_src' => 'hukum-unej.pdf',
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $service = new MongoDocumentChunkSyncService(new FakeDocumentChunkMongoSource([
            $this->document(
                mongoId: '6a1d71c5b922e980ff6fba1a',
                documentId: '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
                embedding: [0.1, 0.2, -0.3],
            ),
        ]));

        $summary = $service->syncCycle();

        self::assertTrue($summary['lock_acquired']);
        self::assertSame(1, $summary['inserted']);
        self::assertSame(0, $summary['failed']);

        $chunk = DB::table('file_chunks')->first();

        self::assertNotNull($chunk);
        self::assertSame(1, $chunk->id_file);
        self::assertSame('6a1d71c5b922e980ff6fba1a', $chunk->mongo_object_id);
        self::assertSame('[0.1,0.2,-0.3]', $chunk->embedding);
    }

    public function test_it_rescans_safely_without_duplicate_rows_when_cursor_cache_is_lost(): void
    {
        DB::table('file')->insert([
            'id' => 1,
            'file_src' => 'hukum-unej.pdf',
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $documents = [
            $this->document(
                mongoId: '6a1d71c5b922e980ff6fba1a',
                documentId: '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
                embedding: [0.4, 0.5],
            ),
        ];

        $service = new MongoDocumentChunkSyncService(new FakeDocumentChunkMongoSource($documents));

        $service->syncCycle();
        Cache::forget((string) config('documents.mongo_chunk_sync.cursor_cache_key'));

        $summary = $service->syncCycle();

        self::assertSame(1, $summary['already_synced']);
        self::assertSame(1, DB::table('file_chunks')->count());
    }

    public function test_it_does_not_treat_legacy_chunk_id_only_rows_as_already_synced(): void
    {
        DB::table('file')->insert([
            'id' => 1,
            'file_src' => 'hukum-unej.pdf',
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('file_chunks')->insert([
            'id_file' => 1,
            'chunk_id' => \Ramsey\Uuid\Uuid::uuid5(
                \Ramsey\Uuid\Uuid::NAMESPACE_URL,
                'mongo-document-chunk:6a1d71c5b922e980ff6fba1a',
            )->toString(),
            'mongo_object_id' => null,
            'embedding' => '[0.9]',
            'created_at' => now()->subMinute(),
            'updated_at' => now()->subMinute(),
        ]);

        $service = new MongoDocumentChunkSyncService(new FakeDocumentChunkMongoSource([
            $this->document(
                mongoId: '6a1d71c5b922e980ff6fba1a',
                documentId: '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
                embedding: [0.4, 0.5],
            ),
        ]));

        $summary = $service->syncCycle();

        self::assertSame(1, $summary['inserted']);
        self::assertSame(0, $summary['already_synced']);
        self::assertSame(2, DB::table('file_chunks')->count());
    }

    public function test_it_retries_backlog_before_fetching_new_documents(): void
    {
        $documents = [
            $this->document(
                mongoId: '6a1d71c5b922e980ff6fba1a',
                documentId: '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
                embedding: [0.1],
            ),
            $this->document(
                mongoId: '6a1d71c5b922e980ff6fba1b',
                documentId: '332407a7-9194-4116-9502-b07f387645e9',
                embedding: [0.2],
            ),
        ];

        $service = new MongoDocumentChunkSyncService(new FakeDocumentChunkMongoSource($documents));

        $firstSummary = $service->syncCycle(batch: 1);

        self::assertSame(1, $firstSummary['missing_file']);
        self::assertSame(1, $firstSummary['backlog_size']);

        DB::table('file')->insert([
            [
                'id' => 1,
                'file_src' => 'hukum-unej.pdf',
                'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'file_src' => 'INV-SAMPLE.pdf',
                'doc_id' => '332407a7-9194-4116-9502-b07f387645e9',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $secondSummary = $service->syncCycle(batch: 1);

        self::assertSame(1, $secondSummary['retried']);
        self::assertSame(1, $secondSummary['fetched']);
        self::assertSame(2, $secondSummary['inserted']);
        self::assertSame(0, $secondSummary['backlog_size']);
        self::assertSame(2, DB::table('file_chunks')->count());
    }

    public function test_it_keeps_cursor_and_backlog_unchanged_when_source_fetch_fails(): void
    {
        Cache::forever((string) config('documents.mongo_chunk_sync.cursor_cache_key'), '6a1d71c5b922e980ff6fba1a');
        Cache::forever((string) config('documents.mongo_chunk_sync.retry_backlog_cache_key'), ['6a1d71c5b922e980ff6fba1b']);

        $source = (new FakeDocumentChunkMongoSource([]))
            ->failFetchByIds([new TransientMongoDocumentChunkSourceException('backlog fetch failed after retry')]);

        $service = new MongoDocumentChunkSyncService($source);

        try {
            $service->syncCycle();
            self::fail('Expected sync cycle to fail.');
        } catch (TransientMongoDocumentChunkSourceException $exception) {
            self::assertTrue($service->isTransientMongoFailure($exception));
        }

        self::assertSame('6a1d71c5b922e980ff6fba1a', Cache::get((string) config('documents.mongo_chunk_sync.cursor_cache_key')));
        self::assertSame(['6a1d71c5b922e980ff6fba1b'], Cache::get((string) config('documents.mongo_chunk_sync.retry_backlog_cache_key')));
    }

    public function test_it_reports_and_resets_sync_state_explicitly(): void
    {
        Cache::forever((string) config('documents.mongo_chunk_sync.cursor_cache_key'), '6a1d71c5b922e980ff6fba1a');
        Cache::forever((string) config('documents.mongo_chunk_sync.retry_backlog_cache_key'), [
            '6a1d71c5b922e980ff6fba1b',
            '6a1d71c5b922e980ff6fba1c',
        ]);

        $service = new MongoDocumentChunkSyncService(new FakeDocumentChunkMongoSource([]));

        self::assertSame([
            'cursor' => '6a1d71c5b922e980ff6fba1a',
            'retry_backlog_count' => 2,
        ], $service->currentSyncState());

        $service->resetSyncState();

        self::assertSame([
            'cursor' => null,
            'retry_backlog_count' => 0,
        ], $service->currentSyncState());
    }

    public function test_it_fails_explicitly_when_mongo_object_id_column_is_not_available(): void
    {
        \Schema::table('file_chunks', static function ($table): void {
            $table->dropUnique(['mongo_object_id']);
            $table->dropColumn('mongo_object_id');
        });

        $service = new MongoDocumentChunkSyncService(new FakeDocumentChunkMongoSource([
            $this->document(
                mongoId: '6a1d71c5b922e980ff6fba1a',
                documentId: '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
                embedding: [0.1],
            ),
        ]));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('The file_chunks.mongo_object_id column is required for Mongo chunk sync.');

        $service->syncCycle();
    }

    /**
     * @param  list<float>  $embedding
     * @return array<string, mixed>
     */
    private function document(string $mongoId, string $documentId, array $embedding): array
    {
        return [
            '_id' => $mongoId,
            'document_id' => $documentId,
            'page_number' => 1,
            'chunk_index' => 0,
            'chunk_size' => 1200,
            'chunk_overlap' => 150,
            'page_overlap_chars' => 0,
            'has_page_overlap' => false,
            'embedding' => $embedding,
            'created_at' => now(),
        ];
    }
}
