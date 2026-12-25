<?php

namespace Tests\Feature\Console;

use App\Modules\Shared\Application\Services\AsyncDocumentParseDispatchService;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\FileCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\SharedDocumentsDatabase;
use Tests\TestCase;

final class DispatchDocumentParsingCommandTest extends TestCase
{
    use SharedDocumentsDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSharedDocumentsDatabase();
        config()->set('documents.async_dispatch.batch', 50);
        config()->set('documents.async_dispatch.base_url', 'http://fastapi.test/docparser');
    }

    protected function tearDown(): void
    {
        $this->tearDownSharedDocumentsDatabase();

        parent::tearDown();
    }

    public function test_command_submits_only_pending_parseable_files(): void
    {
        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);
        $otherCategory = FileCategory::query()->create([
            'category' => 'Photo',
            'path' => '/storage/app/public',
            'need_parse' => false,
        ]);

        $pending = File::query()->create([
            'file_src' => 'pending.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => null,
        ]);
        $processing = File::query()->create([
            'file_src' => 'processing.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '332407a7-9194-4116-9502-b07f387645e9',
            'completed_parse' => false,
        ]);
        DB::table('file_chunks')->insert([
            'id_file' => $processing->id,
            'embedding' => '[0.1,0.2]',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        File::query()->create([
            'file_src' => 'skip.pdf',
            'id_file_category' => $otherCategory->id,
            'doc_id' => '93fc7211-b5fe-4319-b4d0-a65bb2407345',
            'completed_parse' => null,
        ]);

        Http::fake([
            'http://fastapi.test/docparser/parse-path' => Http::response(['status' => 'queued'], 202),
        ]);

        $this->app->instance(
            AsyncDocumentParseDispatchService::class,
            new AsyncDocumentParseDispatchService(
                static fn () => new class
                {
                    public function findOne(array $filter, array $options = []): ?array
                    {
                        return ($filter['document_id'] ?? null) === '332407a7-9194-4116-9502-b07f387645e9'
                            ? [
                                'document_id' => '332407a7-9194-4116-9502-b07f387645e9',
                                'status' => 'completed',
                                'progress' => ['processed_chunks' => 1, 'persisted_vectors' => 1],
                            ]
                            : null;
                    }
                },
                static fn () => new class
                {
                    public function updateMany(array $filter, array $update): object
                    {
                        return new class
                        {
                            public function getMatchedCount(): int
                            {
                                return 3;
                            }

                            public function getModifiedCount(): int
                            {
                                return 3;
                            }
                        };
                    }
                },
            ),
        );

        $this->artisan('shared:documents:parse')
            ->expectsOutputToContain('Document parsing submit cycle completed.')
            ->expectsOutputToContain('parseable files: 2')
            ->expectsOutputToContain('pending files: 1')
            ->expectsOutputToContain('submitted files: 1')
            ->expectsOutputToContain('completed files: 1')
            ->expectsOutputToContain('failed files: 0')
            ->expectsOutputToContain('skipped files: 1')
            ->assertExitCode(0);

        self::assertSame(false, $pending->fresh()->completed_parse);
        self::assertSame(true, $processing->fresh()->completed_parse);
        Http::assertSentCount(1);
    }

    public function test_command_honors_limit_option_only_for_null_pending_files(): void
    {
        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);

        $first = File::query()->create([
            'file_src' => 'first.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => null,
        ]);
        $second = File::query()->create([
            'file_src' => 'second.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '332407a7-9194-4116-9502-b07f387645e9',
            'completed_parse' => null,
        ]);
        $inFlight = File::query()->create([
            'file_src' => 'processing.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '93fc7211-b5fe-4319-b4d0-a65bb2407345',
            'completed_parse' => false,
        ]);
        DB::table('file_chunks')->insert([
            'id_file' => $inFlight->id,
            'embedding' => '[0.1,0.2]',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Http::fake([
            'http://fastapi.test/docparser/parse-path' => Http::response(['status' => 'queued'], 202),
        ]);

        $this->app->instance(
            AsyncDocumentParseDispatchService::class,
            new AsyncDocumentParseDispatchService(
                static fn () => new class
                {
                    public function findOne(array $filter, array $options = []): ?array
                    {
                        return ($filter['document_id'] ?? null) === '93fc7211-b5fe-4319-b4d0-a65bb2407345'
                            ? [
                                'document_id' => '93fc7211-b5fe-4319-b4d0-a65bb2407345',
                                'status' => 'completed',
                                'progress' => ['processed_chunks' => 1, 'persisted_vectors' => 1],
                            ]
                            : null;
                    }
                },
                static fn () => new class
                {
                    public function updateMany(array $filter, array $update): object
                    {
                        return new class
                        {
                            public function getMatchedCount(): int
                            {
                                return 2;
                            }

                            public function getModifiedCount(): int
                            {
                                return 2;
                            }
                        };
                    }
                },
            ),
        );

        $this->artisan('shared:documents:parse', ['--limit' => 1])
            ->expectsOutputToContain('pending files: 1')
            ->expectsOutputToContain('submitted files: 1')
            ->expectsOutputToContain('completed files: 1')
            ->expectsOutputToContain('skipped files: 2')
            ->assertExitCode(0);

        self::assertSame(false, $first->fresh()->completed_parse);
        self::assertNull($second->fresh()->completed_parse);
        self::assertSame(true, $inFlight->fresh()->completed_parse);
    }
}
