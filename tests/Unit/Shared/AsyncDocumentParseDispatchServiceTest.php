<?php

namespace Tests\Unit\Shared;

use App\Modules\Shared\Application\Services\AsyncDocumentParseDispatchService;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\FileCategory;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\Support\SharedDocumentsDatabase;
use Tests\TestCase;

final class AsyncDocumentParseDispatchServiceTest extends TestCase
{
    use SharedDocumentsDatabase;

    private AsyncDocumentParseDispatchService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSharedDocumentsDatabase();
        config()->set('documents.async_dispatch.base_url', 'http://fastapi.test/docparser');
        config()->set('documents.async_dispatch.batch', 50);
        $this->service = new AsyncDocumentParseDispatchService;
    }

    protected function tearDown(): void
    {
        $this->tearDownSharedDocumentsDatabase();

        parent::tearDown();
    }

    public function test_it_submits_pending_file_and_marks_completed_parse_false(): void
    {
        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);

        $file = File::query()->create([
            'file_src' => 'hukum-unej.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => null,
        ]);

        Http::fake([
            'http://fastapi.test/docparser/parse-path' => Http::response(['status' => 'queued'], 202),
        ]);

        $service = new AsyncDocumentParseDispatchService(
            static fn () => new class
            {
                public function findOne(array $filter, array $options = []): ?array
                {
                    return null;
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
                            return 0;
                        }

                        public function getModifiedCount(): int
                        {
                            return 0;
                        }
                    };
                }
            },
        );

        $summary = $service->dispatchPending();

        self::assertSame(1, $summary['submitted']);
        self::assertSame(false, $file->fresh()->completed_parse);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'http://fastapi.test/docparser/parse-path'
                && $request['path'] === '/storage/app/documents/kurikulum/hukum-unej.pdf'
                && $request['document_id'] === '2804c0f4-70d1-4c95-a03c-ef3c7037addf';
        });
    }

    public function test_it_keeps_completed_parse_null_when_submit_fails(): void
    {
        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);

        $file = File::query()->create([
            'file_src' => 'hukum-unej.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => null,
        ]);

        Http::fake([
            'http://fastapi.test/docparser/parse-path' => static fn () => throw new ConnectionException('timeout'),
        ]);

        $summary = $this->service->dispatchPending();

        self::assertSame(0, $summary['submitted']);
        self::assertSame(1, $summary['failed']);
        self::assertNull($file->fresh()->completed_parse);
    }

    public function test_it_skips_files_that_are_not_pending_async_parse(): void
    {
        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);

        File::query()->create([
            'file_src' => 'queued.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => false,
        ]);
        File::query()->create([
            'file_src' => 'done.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '332407a7-9194-4116-9502-b07f387645e9',
            'completed_parse' => true,
        ]);

        Http::fake();

        $summary = $this->service->dispatchPending();

        self::assertSame(2, $summary['parseable']);
        self::assertSame(0, $summary['pending']);
        self::assertSame(0, $summary['submitted']);
        Http::assertNothingSent();
    }

    public function test_it_reuses_existing_active_job_without_submitting_duplicate(): void
    {
        Log::spy();
        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);
        $file = File::query()->create([
            'file_src' => 'queued.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => null,
        ]);
        Http::fake();
        $service = new AsyncDocumentParseDispatchService(static fn () => new class
        {
            public function findOne(array $filter, array $options = []): ?array
            {
                return [
                    'job_id' => 'existing-job-id',
                    'document_id' => $filter['document_id'],
                    'status' => 'queued',
                ];
            }
        });

        self::assertTrue($service->submitFile((int) $file->getKey()));

        self::assertSame(false, $file->fresh()->completed_parse);
        Http::assertNothingSent();
        Log::shouldHaveReceived('info')->withArgs(static function (string $message, array $context): bool {
            return $message === 'Async document parser dispatch reused active job.'
                && $context['job_id'] === 'existing-job-id'
                && $context['status'] === 'queued';
        })->once();
    }

    public function test_it_reuses_active_job_for_an_inflight_file_when_requested_again(): void
    {
        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);
        $file = File::query()->create([
            'file_src' => 'processing.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => false,
        ]);
        Http::fake();
        $service = new AsyncDocumentParseDispatchService(static fn () => new class
        {
            public function findOne(array $filter, array $options = []): ?array
            {
                return isset($filter['status']['$in'])
                    ? [
                        'job_id' => 'processing-job-id',
                        'document_id' => $filter['document_id'],
                        'status' => 'processing',
                        'progress' => ['percentage' => 46],
                    ]
                    : null;
            }
        });

        self::assertTrue($service->submitFile((int) $file->getKey()));

        self::assertSame(false, $file->fresh()->completed_parse);
        Http::assertNothingSent();
    }

    public function test_it_does_not_recover_stale_file_while_any_job_is_active(): void
    {
        config()->set('documents.async_dispatch.reconcile_stale_after_minutes', 15);
        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);
        $file = File::query()->create([
            'file_src' => 'processing.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => false,
        ]);
        DB::table('file')->where('id', $file->id)->update(['updated_at' => now()->subMinutes(16)]);
        Http::fake();
        $service = new AsyncDocumentParseDispatchService(static fn () => new class
        {
            public function findOne(array $filter, array $options = []): ?array
            {
                if (isset($filter['status']['$in'])) {
                    return [
                        'job_id' => 'processing-job-id',
                        'document_id' => $filter['document_id'],
                        'status' => 'processing',
                        'progress' => ['percentage' => 46],
                    ];
                }

                return [
                    'job_id' => 'newer-failed-job-id',
                    'document_id' => $filter['document_id'],
                    'status' => 'failed',
                ];
            }
        });

        $summary = $service->dispatchPending();

        self::assertSame(0, $summary['recovered']);
        self::assertSame(0, $summary['submitted']);
        self::assertSame(false, $file->fresh()->completed_parse);
        Http::assertNothingSent();
    }

    public function test_it_marks_inflight_files_completed_when_mongo_job_status_is_completed(): void
    {
        Log::spy();

        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);

        $file = File::query()->create([
            'file_src' => 'hukum-unej.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => false,
        ]);
        DB::table('file_chunks')->insert([
            'id_file' => $file->id,
            'embedding' => '[0.1,0.2]',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $service = new AsyncDocumentParseDispatchService(
            static fn () => new class
            {
                public function findOne(array $filter, array $options = []): ?array
                {
                    return ($filter['document_id'] ?? null) === '2804c0f4-70d1-4c95-a03c-ef3c7037addf'
                        ? [
                            'document_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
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
                            return 4;
                        }

                        public function getModifiedCount(): int
                        {
                            return 4;
                        }
                    };
                }
            },
        );

        $summary = $service->dispatchPending();

        self::assertSame(1, $summary['completed']);
        self::assertSame(true, $file->fresh()->completed_parse);
        Log::shouldHaveReceived('info')->withArgs(static function (string $message, array $context): bool {
            return $message === 'Async document parse job polled.'
                && $context['document_id'] === '2804c0f4-70d1-4c95-a03c-ef3c7037addf'
                && $context['mongo_status'] === 'completed'
                && $context['job_found'] === true;
        })->once();
        Log::shouldHaveReceived('info')->withArgs(static function (string $message, array $context): bool {
            return $message === 'Async document chunk embeddings cleared.'
                && $context['document_id'] === '2804c0f4-70d1-4c95-a03c-ef3c7037addf'
                && $context['matched_count'] === 4
                && $context['modified_count'] === 4;
        })->once();
        Log::shouldHaveReceived('info')->withArgs(static function (string $message, array $context): bool {
            return $message === 'Async document parse marked completed.'
                && $context['document_id'] === '2804c0f4-70d1-4c95-a03c-ef3c7037addf'
                && $context['mongo_status'] === 'completed'
                && $context['completed_parse'] === true;
        })->once();
    }

    public function test_it_unsets_mongo_embeddings_after_postgresql_vectors_are_complete(): void
    {
        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);

        $file = File::query()->create([
            'file_src' => 'hukum-unej.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => false,
        ]);
        DB::table('file_chunks')->insert([
            'id_file' => $file->id,
            'embedding' => '[0.1,0.2]',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $capture = new class
        {
            public ?array $filter = null;

            public ?array $update = null;
        };

        $service = new AsyncDocumentParseDispatchService(
            static fn () => new class
            {
                public function findOne(array $filter, array $options = []): ?array
                {
                    return [
                        'document_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
                        'status' => 'completed',
                        'progress' => ['processed_chunks' => 1, 'persisted_vectors' => 1],
                    ];
                }
            },
            function () use ($capture) {
                return new class($capture)
                {
                    public function __construct(private object $capture) {}

                    public function updateMany(array $filter, array $update): object
                    {
                        $this->capture->filter = $filter;
                        $this->capture->update = $update;

                        return new class
                        {
                            public function getMatchedCount(): int
                            {
                                return 1;
                            }

                            public function getModifiedCount(): int
                            {
                                return 1;
                            }
                        };
                    }
                };
            },
        );

        $summary = $service->dispatchPending();

        self::assertSame(1, $summary['completed']);
        self::assertNotNull($capture->filter);
        self::assertSame('2804c0f4-70d1-4c95-a03c-ef3c7037addf', $capture->filter['document_id']);
        self::assertCount(1, $capture->filter);
        self::assertSame('', $capture->update['$unset']['embedding']);
    }

    public function test_it_keeps_inflight_files_false_when_mongo_job_is_not_completed(): void
    {
        Log::spy();

        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);

        $file = File::query()->create([
            'file_src' => 'hukum-unej.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => false,
        ]);
        $service = new AsyncDocumentParseDispatchService(static fn () => new class
        {
            public function findOne(array $filter, array $options = []): ?array
            {
                return ($filter['document_id'] ?? null) === '2804c0f4-70d1-4c95-a03c-ef3c7037addf'
                    ? ['document_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf', 'status' => 'processing']
                    : null;
            }
        });

        $summary = $service->dispatchPending();

        self::assertSame(0, $summary['completed']);
        self::assertSame(false, $file->fresh()->completed_parse);
        Log::shouldHaveReceived('info')->withArgs(static function (string $message, array $context): bool {
            return $message === 'Async document parse job polled.'
                && $context['document_id'] === '2804c0f4-70d1-4c95-a03c-ef3c7037addf'
                && $context['mongo_status'] === 'processing'
                && $context['job_found'] === true;
        })->once();
        Log::shouldNotHaveReceived('info', [\Mockery::on(static function (string $message): bool {
            return $message === 'Async document parse marked completed.';
        })]);
    }

    public function test_it_keeps_inflight_files_false_when_chunk_embedding_cleanup_fails(): void
    {
        Log::spy();

        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);

        $file = File::query()->create([
            'file_src' => 'hukum-unej.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => false,
        ]);
        DB::table('file_chunks')->insert([
            'id_file' => $file->id,
            'embedding' => '[0.1,0.2]',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $service = new AsyncDocumentParseDispatchService(
            static fn () => new class
            {
                public function findOne(array $filter, array $options = []): ?array
                {
                    return ($filter['document_id'] ?? null) === '2804c0f4-70d1-4c95-a03c-ef3c7037addf'
                        ? [
                            'document_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
                            'status' => 'completed',
                            'progress' => ['processed_chunks' => 1, 'persisted_vectors' => 1],
                        ]
                        : null;
                }
            },
            static fn () => new class
            {
                public function updateMany(array $filter, array $update): never
                {
                    throw new \RuntimeException('Mongo cleanup failed.');
                }
            },
        );

        $summary = $service->dispatchPending();

        self::assertSame(0, $summary['completed']);
        self::assertSame(false, $file->fresh()->completed_parse);
        Log::shouldHaveReceived('warning')->withArgs(static function (string $message, array $context): bool {
            return $message === 'Async document chunk embedding cleanup failed.'
                && $context['document_id'] === '2804c0f4-70d1-4c95-a03c-ef3c7037addf'
                && $context['mongo_status'] === 'completed'
                && $context['error'] === 'Mongo cleanup failed.';
        })->once();
        Log::shouldNotHaveReceived('info', [\Mockery::on(static function (string $message): bool {
            return $message === 'Async document parse marked completed.';
        })]);
    }

    public function test_it_logs_when_no_mongo_job_is_found_for_inflight_file(): void
    {
        Log::spy();

        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);

        $file = File::query()->create([
            'file_src' => 'hukum-unej.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => false,
        ]);

        $service = new AsyncDocumentParseDispatchService(static fn () => new class
        {
            public function findOne(array $filter, array $options = []): ?array
            {
                return null;
            }
        });

        $summary = $service->dispatchPending();

        self::assertSame(0, $summary['completed']);
        self::assertSame(false, $file->fresh()->completed_parse);
        Log::shouldHaveReceived('info')->withArgs(static function (string $message, array $context): bool {
            return $message === 'Async document parse job polled.'
                && $context['document_id'] === '2804c0f4-70d1-4c95-a03c-ef3c7037addf'
                && $context['job_found'] === false
                && $context['mongo_status'] === null;
        })->once();
    }

    public function test_it_recovers_and_resubmits_stale_inflight_file_without_mongo_job(): void
    {
        config()->set('documents.async_dispatch.reconcile_stale_after_minutes', 15);
        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);
        $file = File::query()->create([
            'file_src' => 'stale.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => false,
        ]);
        DB::table('file')->where('id', $file->id)->update(['updated_at' => now()->subMinutes(16)]);
        Http::fake([
            'http://fastapi.test/docparser/parse-path' => Http::response(['status' => 'queued'], 202),
        ]);
        $service = new AsyncDocumentParseDispatchService(static fn () => new class
        {
            public function findOne(array $filter, array $options = []): ?array
            {
                return null;
            }
        });

        $summary = $service->dispatchPending();

        self::assertSame(1, $summary['recovered']);
        self::assertSame(1, $summary['submitted']);
        self::assertSame(false, $file->fresh()->completed_parse);
        Http::assertSentCount(1);
    }

    public function test_it_recovers_and_resubmits_stale_inflight_file_with_failed_mongo_job(): void
    {
        config()->set('documents.async_dispatch.reconcile_stale_after_minutes', 15);
        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);
        $file = File::query()->create([
            'file_src' => 'failed.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => false,
        ]);
        DB::table('file')->where('id', $file->id)->update(['updated_at' => now()->subMinutes(16)]);
        Http::fake([
            'http://fastapi.test/docparser/parse-path' => Http::response(['status' => 'queued'], 202),
        ]);
        $service = new AsyncDocumentParseDispatchService(static fn () => new class
        {
            public function findOne(array $filter, array $options = []): ?array
            {
                if (isset($filter['status']['$in'])) {
                    return null;
                }

                return ['document_id' => $filter['document_id'], 'status' => 'failed'];
            }
        });

        $summary = $service->dispatchPending();

        self::assertSame(1, $summary['recovered']);
        self::assertSame(1, $summary['submitted']);
        self::assertSame(false, $file->fresh()->completed_parse);
        Http::assertSentCount(1);
    }
}
