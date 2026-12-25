<?php

namespace Tests\Feature\Console;

use App\Modules\Shared\Application\Services\DocumentChunkReembeddingService;
use App\Modules\Shared\Application\Services\DocumentChunkMongoSource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakeDocumentChunkMongoSource;
use Tests\Support\SharedMongoChunkSyncDatabase;
use Tests\TestCase;

final class DocumentChunkReembeddingCommandTest extends TestCase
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

    public function test_command_reembeds_null_embeddings_and_prints_summary(): void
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
                ->push([
                    'embedding' => [0.1, 0.2],
                ], 200)
                ->push([], 500),
        ]);

        $this->app->instance(DocumentChunkMongoSource::class, new FakeDocumentChunkMongoSource([
            [
                '_id' => '6a1d71c5b922e980ff6fba1a',
                'content' => 'Konten sukses',
            ],
            [
                '_id' => '6a1d71c5b922e980ff6fba1b',
                'content' => 'Konten gagal',
            ],
        ]));
        $this->app->instance(DocumentChunkReembeddingService::class, new DocumentChunkReembeddingService(
            $this->app->make(DocumentChunkMongoSource::class),
        ));

        $this->artisan('shared:documents:re-embedding')
            ->expectsOutputToContain('Document chunk re-embedding completed.')
            ->expectsOutputToContain('scanned rows: 2')
            ->expectsOutputToContain('updated rows: 1')
            ->expectsOutputToContain('skipped rows: 0')
            ->expectsOutputToContain('failed rows: 1')
            ->assertExitCode(0);

        self::assertSame('[0.1,0.2]', DB::table('file_chunks')->where('id', 1)->value('embedding'));
        self::assertNull(DB::table('file_chunks')->where('id', 2)->value('embedding'));
    }

    public function test_command_honors_batch_option(): void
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

        $this->app->instance(DocumentChunkReembeddingService::class, new DocumentChunkReembeddingService(
            new FakeDocumentChunkMongoSource([
                [
                    '_id' => '6a1d71c5b922e980ff6fba1a',
                    'content' => 'Konten satu',
                ],
                [
                    '_id' => '6a1d71c5b922e980ff6fba1b',
                    'content' => 'Konten dua',
                ],
            ]),
        ));

        $this->artisan('shared:documents:re-embedding', ['--batch' => 1])
            ->expectsOutputToContain('scanned rows: 1')
            ->expectsOutputToContain('updated rows: 1')
            ->assertExitCode(0);

        self::assertSame('[0.1,0.2]', DB::table('file_chunks')->where('id', 1)->value('embedding'));
        self::assertNull(DB::table('file_chunks')->where('id', 2)->value('embedding'));
    }

    public function test_command_returns_failure_for_global_configuration_errors(): void
    {
        config()->set('documents.parser.base_url', '');
        config()->set('documents.similarity_search.base_url', '');

        DB::table('file_chunks')->insert([
            'id' => 1,
            'id_file' => 1,
            'mongo_object_id' => '6a1d71c5b922e980ff6fba1a',
            'embedding' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->app->instance(DocumentChunkReembeddingService::class, new DocumentChunkReembeddingService(
            new FakeDocumentChunkMongoSource([
                [
                    '_id' => '6a1d71c5b922e980ff6fba1a',
                    'content' => 'Konten satu',
                ],
            ]),
        ));

        $this->artisan('shared:documents:re-embedding')
            ->expectsOutputToContain('Re-embedding parser base URL is not configured.')
            ->assertExitCode(1);
    }
}
