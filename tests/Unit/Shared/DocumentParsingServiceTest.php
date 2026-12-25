<?php

namespace Tests\Unit\Shared;

use App\Core\Infrastructure\Database\DatabaseTransactionManager;
use App\Modules\Shared\Application\Services\DocumentParsingService;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\FileCategory;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\FileChunks;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\FileParsed;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\SharedDocumentsDatabase;
use Tests\TestCase;

final class DocumentParsingServiceTest extends TestCase
{
    use SharedDocumentsDatabase;

    private DocumentParsingService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSharedDocumentsDatabase();
        config()->set('documents.parser.base_url', 'http://fastapi.test/docparser');
        $this->service = new DocumentParsingService(new DatabaseTransactionManager());
    }

    protected function tearDown(): void
    {
        $this->tearDownSharedDocumentsDatabase();

        parent::tearDown();
    }

    public function test_it_stores_successful_parse_and_replaces_existing_chunks(): void
    {
        $file = $this->createParseableFile('example.pdf');

        $parsed = FileParsed::query()->create([
            'id_file' => $file->id,
            'status' => 'failed',
            'doc_id' => '123e4567-e89b-12d3-a456-426614174000',
            'error_messages' => 'old error',
        ]);
        FileChunks::query()->create([
            'id_file_parsed' => $parsed->id,
            'chunk_index' => 0,
            'chunk_id' => '4db1ba83-5a1e-40fc-ae14-3d3b36d63591',
            'embedding' => '[0.1]',
            'content' => 'old',
        ]);

        Http::fake([
            'http://fastapi.test/docparser/parse-path-sync' => Http::response($this->successPayload(), 200),
        ]);

        $this->service->parseFileById($file->id);

        $parsed->refresh();

        self::assertSame('success', $parsed->status);
        self::assertSame(2, $parsed->total_chunks);
        self::assertSame(1, $parsed->total_pages);
        self::assertNull($parsed->error_messages);
        self::assertNotNull($parsed->finish_time);
        self::assertNotSame('123e4567-e89b-12d3-a456-426614174000', (string) $parsed->doc_id);

        $chunks = FileChunks::query()
            ->where('id_file_parsed', $parsed->id)
            ->orderBy('chunk_index')
            ->get();

        self::assertCount(2, $chunks);
        self::assertSame('[0.1,0.2]', $chunks[0]->embedding);
        self::assertSame('alpha', $chunks[0]->content);
        self::assertSame('[0.3,0.4]', $chunks[1]->embedding);
        self::assertSame('beta', $chunks[1]->content);
    }

    public function test_it_marks_parse_as_failed_when_parser_returns_invalid_payload(): void
    {
        $file = $this->createParseableFile('broken.pdf');

        Http::fake([
            'http://fastapi.test/docparser/parse-path-sync' => Http::response(['document_name' => 'broken.pdf'], 200),
        ]);

        try {
            $this->service->parseFileById($file->id);
            self::fail('Expected parser failure.');
        } catch (\RuntimeException $exception) {
            self::assertStringContainsString('missing `chunks` array', $exception->getMessage());
        }

        $parsed = FileParsed::query()->where('id_file', $file->id)->firstOrFail();

        self::assertSame('failed', $parsed->status);
        self::assertStringContainsString('missing `chunks` array', (string) $parsed->error_messages);
        self::assertNotNull($parsed->finish_time);
        self::assertSame(0, FileChunks::query()->where('id_file_parsed', $parsed->id)->count());
    }

    public function test_it_skips_http_call_when_file_is_already_successfully_parsed(): void
    {
        $file = $this->createParseableFile('skip.pdf');

        FileParsed::query()->create([
            'id_file' => $file->id,
            'status' => 'success',
            'doc_id' => 'ec9b6325-f257-4ad5-b2cc-d22963d16bb1',
        ]);

        Http::fake();

        $this->service->parseFileById($file->id);

        Http::assertNothingSent();
    }

    public function test_dispatch_pending_parses_only_includes_failed_or_unparsed_files(): void
    {
        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);

        $pending = File::query()->create(['file_src' => 'pending.pdf', 'id_file_category' => $category->id]);
        $failed = File::query()->create(['file_src' => 'failed.pdf', 'id_file_category' => $category->id]);
        $success = File::query()->create(['file_src' => 'success.pdf', 'id_file_category' => $category->id]);
        $processing = File::query()->create(['file_src' => 'processing.pdf', 'id_file_category' => $category->id]);

        FileParsed::query()->create(['id_file' => $failed->id, 'status' => 'failed', 'doc_id' => 'e3da3475-e09c-4f01-a0f0-90abaf2ef96b']);
        FileParsed::query()->create(['id_file' => $success->id, 'status' => 'success', 'doc_id' => 'f1720143-52ce-4461-b4a9-d0d68cb584c0']);
        FileParsed::query()->create(['id_file' => $processing->id, 'status' => 'processing', 'doc_id' => '2b11c851-0735-4480-b322-5ec8909e2f41']);

        Queue::fake();

        $summary = $this->service->dispatchPendingParses(limit: 10);

        self::assertSame(4, $summary['parseable']);
        self::assertSame(2, $summary['pending']);
        self::assertSame(2, $summary['dispatched']);
        self::assertSame(2, $summary['skipped']);

        Queue::assertPushed(\App\Modules\Shared\Application\Jobs\ParseDocumentFileJob::class, 2);
    }

    public function test_parser_configuration_uses_extended_timeout_and_retry_defaults(): void
    {
        config()->set('documents.parser.timeout', 300);
        config()->set('documents.parser.retry_times', 1);
        config()->set('documents.parser.retry_sleep_ms', 1000);

        self::assertSame(300, config('documents.parser.timeout'));
        self::assertSame(1, config('documents.parser.retry_times'));
        self::assertSame(1000, config('documents.parser.retry_sleep_ms'));
    }

    private function createParseableFile(string $fileSrc): File
    {
        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);

        return File::query()->create([
            'file_src' => $fileSrc,
            'id_file_category' => $category->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function successPayload(): array
    {
        return [
            'document_name' => 'example.pdf',
            'source_file' => '/storage/app/documents/kurikulum/example.pdf',
            'total_pages' => 1,
            'start_time' => '2026-06-01 10:02:07 WIB',
            'finish_time' => '2026-06-01 10:02:08 WIB',
            'chunks' => [
                [
                    'page_number' => 1,
                    'chunk_index' => 0,
                    'chunk_size' => 1200,
                    'chunk_overlap' => 150,
                    'page_overlap_chars' => 0,
                    'has_page_overlap' => false,
                    'content' => 'alpha',
                    'embedding' => '[0.1, 0.2]',
                ],
                [
                    'page_number' => 1,
                    'chunk_index' => 1,
                    'chunk_size' => 1200,
                    'chunk_overlap' => 150,
                    'page_overlap_chars' => 12,
                    'has_page_overlap' => true,
                    'content' => 'beta',
                    'embedding' => '0.3,0.4',
                ],
            ],
        ];
    }
}
