<?php

namespace Tests\Feature\Console;

use App\Modules\Shared\Application\Services\MongoDocumentChunkSyncService;
use App\Modules\Shared\Application\Services\TransientMongoDocumentChunkSourceException;
use Tests\Support\FakeDocumentChunkMongoSource;
use Tests\Support\SharedMongoChunkSyncDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class SyncMongoDocumentChunksCommandTest extends TestCase
{
    use SharedMongoChunkSyncDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSharedMongoChunkSyncDatabase();
        config()->set('documents.mongo_chunk_sync.batch', 100);
        config()->set('documents.mongo_chunk_sync.sleep_seconds', 10);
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

    public function test_command_runs_single_cycle_and_inserts_rows(): void
    {
        DB::table('file')->insert([
            'id' => 1,
            'file_src' => 'hukum-unej.pdf',
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->app->instance(MongoDocumentChunkSyncService::class, new MongoDocumentChunkSyncService(
            new FakeDocumentChunkMongoSource([
                $this->document('6a1d71c5b922e980ff6fba1a', '2804c0f4-70d1-4c95-a03c-ef3c7037addf'),
            ]),
        ));

        $this->artisan('shared:documents:sync-mongo-chunks')
            ->expectsOutputToContain('Mongo document chunk sync cycle completed.')
            ->expectsOutputToContain('inserted chunks: 1')
            ->expectsOutputToContain('failed documents: 0')
            ->assertExitCode(0);

        self::assertSame(1, DB::table('file_chunks')->count());
        self::assertSame('6a1d71c5b922e980ff6fba1a', DB::table('file_chunks')->value('mongo_object_id'));
    }

    public function test_command_honors_from_mongo_id_override(): void
    {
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

        $this->app->instance(MongoDocumentChunkSyncService::class, new MongoDocumentChunkSyncService(
            new FakeDocumentChunkMongoSource([
                $this->document('6a1d71c5b922e980ff6fba1a', '2804c0f4-70d1-4c95-a03c-ef3c7037addf'),
                $this->document('6a1d71c5b922e980ff6fba1b', '332407a7-9194-4116-9502-b07f387645e9'),
            ]),
        ));

        $this->artisan('shared:documents:sync-mongo-chunks', [
            '--from-mongo-id' => '6a1d71c5b922e980ff6fba1a',
        ])
            ->expectsOutputToContain('inserted chunks: 1')
            ->assertExitCode(0);

        self::assertSame(1, DB::table('file_chunks')->count());
        self::assertSame(2, DB::table('file_chunks')->value('id_file'));
    }

    public function test_command_returns_failure_when_transient_fetch_keeps_failing(): void
    {
        $this->app->instance(MongoDocumentChunkSyncService::class, new MongoDocumentChunkSyncService(
            (new FakeDocumentChunkMongoSource([]))->failFetchAfter([
                new TransientMongoDocumentChunkSourceException('Mongo document chunk read failed after 3 attempt(s) for operation `fetch_after`: timeout'),
            ]),
        ));

        $this->artisan('shared:documents:sync-mongo-chunks')
            ->expectsOutputToContain('Mongo document chunk read failed after 3 attempt(s)')
            ->assertExitCode(1);
    }

    public function test_command_reset_state_rescans_from_start_after_cursor_was_advanced(): void
    {
        DB::table('file')->insert([
            'id' => 1,
            'file_src' => 'hukum-unej.pdf',
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Cache::forever((string) config('documents.mongo_chunk_sync.cursor_cache_key'), '6a1d71c5b922e980ff6fba1b');
        Cache::forever((string) config('documents.mongo_chunk_sync.retry_backlog_cache_key'), ['6a1d71c5b922e980ff6fba1c']);

        $this->app->instance(MongoDocumentChunkSyncService::class, new MongoDocumentChunkSyncService(
            new FakeDocumentChunkMongoSource([
                $this->document('6a1d71c5b922e980ff6fba1a', '2804c0f4-70d1-4c95-a03c-ef3c7037addf'),
            ]),
        ));

        $this->artisan('shared:documents:sync-mongo-chunks', ['--reset-state' => true])
            ->expectsOutputToContain('Resetting Mongo document chunk sync state.')
            ->expectsOutputToContain('previous cursor: 6a1d71c5b922e980ff6fba1b')
            ->expectsOutputToContain('previous retry backlog count: 1')
            ->expectsOutputToContain('sync start override: from beginning')
            ->expectsOutputToContain('inserted chunks: 1')
            ->assertExitCode(0);

        self::assertSame(1, DB::table('file_chunks')->count());
        self::assertSame('6a1d71c5b922e980ff6fba1a', Cache::get((string) config('documents.mongo_chunk_sync.cursor_cache_key')));
        self::assertSame([], Cache::get((string) config('documents.mongo_chunk_sync.retry_backlog_cache_key'), []));
    }

    public function test_command_reset_state_with_from_mongo_id_uses_override_instead_of_old_cursor(): void
    {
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

        Cache::forever((string) config('documents.mongo_chunk_sync.cursor_cache_key'), '6a1d71c5b922e980ff6fba1c');

        $this->app->instance(MongoDocumentChunkSyncService::class, new MongoDocumentChunkSyncService(
            new FakeDocumentChunkMongoSource([
                $this->document('6a1d71c5b922e980ff6fba1a', '2804c0f4-70d1-4c95-a03c-ef3c7037addf'),
                $this->document('6a1d71c5b922e980ff6fba1b', '332407a7-9194-4116-9502-b07f387645e9'),
            ]),
        ));

        $this->artisan('shared:documents:sync-mongo-chunks', [
            '--reset-state' => true,
            '--from-mongo-id' => '6a1d71c5b922e980ff6fba1a',
        ])
            ->expectsOutputToContain('sync start override: 6a1d71c5b922e980ff6fba1a')
            ->expectsOutputToContain('inserted chunks: 1')
            ->assertExitCode(0);

        self::assertSame(1, DB::table('file_chunks')->count());
        self::assertSame(2, DB::table('file_chunks')->value('id_file'));
    }

    public function test_fresh_resync_alias_behaves_like_reset_state(): void
    {
        DB::table('file')->insert([
            'id' => 1,
            'file_src' => 'hukum-unej.pdf',
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Cache::forever((string) config('documents.mongo_chunk_sync.cursor_cache_key'), '6a1d71c5b922e980ff6fba1b');

        $this->app->instance(MongoDocumentChunkSyncService::class, new MongoDocumentChunkSyncService(
            new FakeDocumentChunkMongoSource([
                $this->document('6a1d71c5b922e980ff6fba1a', '2804c0f4-70d1-4c95-a03c-ef3c7037addf'),
            ]),
        ));

        $this->artisan('shared:documents:sync-mongo-chunks', ['--fresh-resync' => true])
            ->expectsOutputToContain('Resetting Mongo document chunk sync state.')
            ->expectsOutputToContain('inserted chunks: 1')
            ->assertExitCode(0);

        self::assertSame(1, DB::table('file_chunks')->count());
    }

    public function test_backfill_command_is_retired(): void
    {
        $this->artisan('shared:documents:backfill-mongo-object-id')
            ->expectsOutputToContain('The legacy mongo_object_id backfill command has been retired.')
            ->assertExitCode(1);
    }

    /**
     * @return array<string, mixed>
     */
    private function document(string $mongoId, string $documentId): array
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
            'embedding' => [0.1, 0.2],
            'created_at' => now(),
        ];
    }
}
