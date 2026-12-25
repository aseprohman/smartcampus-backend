<?php

namespace Tests\Unit\Shared;

use App\Modules\Shared\Application\Services\DocumentChunkReembeddingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakeDocumentChunkMongoSource;
use Tests\Support\SharedMongoChunkSyncDatabase;
use Tests\TestCase;

final class DocumentChunkReembeddingServiceTest extends TestCase
{
    use SharedMongoChunkSyncDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSharedMongoChunkSyncDatabase();
        config()->set('documents.parser.base_url', 'http://fastapi.test/docparser');
        config()->set('documents.similarity_search.base_url', null);
    }

    protected function tearDown(): void
    {
        $this->tearDownSharedMongoChunkSyncDatabase();

        parent::tearDown();
    }

    public function test_it_updates_only_rows_with_null_embedding(): void
    {
        DB::table('file_chunks')->insert([
            [
                'id' => 1,
                'id_file' => 1,
                'mongo_object_id' => '6a1d71c5b922e980ff6fba1a',
                'embedding' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'id_file' => 1,
                'mongo_object_id' => '6a1d71c5b922e980ff6fba1b',
                'embedding' => '[0.9,0.8]',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        Http::fake([
            'http://fastapi.test/docparser/embed' => Http::response([
                'embedding' => [0.1, 0.2],
            ], 200),
        ]);

        $service = new DocumentChunkReembeddingService(new FakeDocumentChunkMongoSource([
            [
                '_id' => '6a1d71c5b922e980ff6fba1a',
                'content' => 'Konten untuk embedding',
            ],
        ]));

        $summary = $service->reembed();

        self::assertSame(1, $summary['scanned']);
        self::assertSame(1, $summary['updated']);
        self::assertSame('[0.1,0.2]', DB::table('file_chunks')->where('id', 1)->value('embedding'));
        self::assertSame('[0.9,0.8]', DB::table('file_chunks')->where('id', 2)->value('embedding'));
    }

    public function test_it_skips_rows_when_mongo_document_is_missing_or_content_is_empty(): void
    {
        DB::table('file_chunks')->insert([
            [
                'id' => 1,
                'id_file' => 1,
                'mongo_object_id' => '6a1d71c5b922e980ff6fba1a',
                'embedding' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'id_file' => 1,
                'mongo_object_id' => '6a1d71c5b922e980ff6fba1b',
                'embedding' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        Http::fake();

        $service = new DocumentChunkReembeddingService(new FakeDocumentChunkMongoSource([
            [
                '_id' => '6a1d71c5b922e980ff6fba1b',
                'content' => '',
            ],
        ]));

        $summary = $service->reembed();

        self::assertSame(2, $summary['scanned']);
        self::assertSame(0, $summary['updated']);
        self::assertSame(2, $summary['skipped']);
        Http::assertNothingSent();
    }

    public function test_it_marks_failed_rows_when_parser_request_fails_and_continues(): void
    {
        DB::table('file_chunks')->insert([
            [
                'id' => 1,
                'id_file' => 1,
                'mongo_object_id' => '6a1d71c5b922e980ff6fba1a',
                'embedding' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'id_file' => 1,
                'mongo_object_id' => '6a1d71c5b922e980ff6fba1b',
                'embedding' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        Http::fake([
            'http://fastapi.test/docparser/embed' => Http::sequence()
                ->push([], 500)
                ->push([
                    'embedding' => '[0.3, 0.4]',
                ], 200),
        ]);

        $service = new DocumentChunkReembeddingService(new FakeDocumentChunkMongoSource([
            [
                '_id' => '6a1d71c5b922e980ff6fba1a',
                'content' => 'Konten gagal',
            ],
            [
                '_id' => '6a1d71c5b922e980ff6fba1b',
                'content' => 'Konten sukses',
            ],
        ]));

        $summary = $service->reembed();

        self::assertSame(2, $summary['scanned']);
        self::assertSame(1, $summary['updated']);
        self::assertSame(1, $summary['failed']);
        self::assertNull(DB::table('file_chunks')->where('id', 1)->value('embedding'));
        self::assertSame('[0.3,0.4]', DB::table('file_chunks')->where('id', 2)->value('embedding'));
    }

    public function test_it_honors_batch_limit(): void
    {
        DB::table('file_chunks')->insert([
            [
                'id' => 1,
                'id_file' => 1,
                'mongo_object_id' => '6a1d71c5b922e980ff6fba1a',
                'embedding' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'id_file' => 1,
                'mongo_object_id' => '6a1d71c5b922e980ff6fba1b',
                'embedding' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        Http::fake([
            'http://fastapi.test/docparser/embed' => Http::response([
                'embedding' => [0.1, 0.2],
            ], 200),
        ]);

        $service = new DocumentChunkReembeddingService(new FakeDocumentChunkMongoSource([
            [
                '_id' => '6a1d71c5b922e980ff6fba1a',
                'content' => 'Konten satu',
            ],
            [
                '_id' => '6a1d71c5b922e980ff6fba1b',
                'content' => 'Konten dua',
            ],
        ]));

        $summary = $service->reembed(1);

        self::assertSame(1, $summary['scanned']);
        self::assertSame(1, $summary['updated']);
        self::assertSame('[0.1,0.2]', DB::table('file_chunks')->where('id', 1)->value('embedding'));
        self::assertNull(DB::table('file_chunks')->where('id', 2)->value('embedding'));
    }
}
