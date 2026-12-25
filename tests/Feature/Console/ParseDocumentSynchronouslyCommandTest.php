<?php

namespace Tests\Feature\Console;

use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\FileCategory;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\FileChunks;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\FileParsed;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\SharedDocumentsDatabase;
use Tests\TestCase;

final class ParseDocumentSynchronouslyCommandTest extends TestCase
{
    use SharedDocumentsDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSharedDocumentsDatabase();
        config()->set('documents.parser.base_url', 'http://fastapi.test/docparser');
        config()->set('documents.parser.dispatch_limit', 50);
    }

    protected function tearDown(): void
    {
        $this->tearDownSharedDocumentsDatabase();

        parent::tearDown();
    }

    public function test_command_parses_pending_files_without_dispatching_jobs(): void
    {
        Queue::fake();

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
        ]);
        $success = File::query()->create([
            'file_src' => 'success.pdf',
            'id_file_category' => $category->id,
        ]);
        File::query()->create([
            'file_src' => 'skip.pdf',
            'id_file_category' => $otherCategory->id,
        ]);

        FileParsed::query()->create([
            'id_file' => $success->id,
            'status' => 'success',
            'doc_id' => '0c4a3476-8231-45a4-9fb7-053b88c6d71b',
        ]);

        Http::fake([
            'http://fastapi.test/docparser/parse-path-sync' => Http::response($this->successPayload(), 200),
        ]);

        $this->artisan('shared:documents:parse-now')
            ->expectsOutputToContain('Synchronous document parsing completed.')
            ->expectsOutputToContain('parseable files: 2')
            ->expectsOutputToContain('pending files: 1')
            ->expectsOutputToContain('processed files: 1')
            ->expectsOutputToContain('failed files: 0')
            ->expectsOutputToContain('skipped files: 1')
            ->assertExitCode(0);

        Queue::assertNothingPushed();
        Http::assertSentCount(1);

        $parsed = FileParsed::query()->where('id_file', $pending->id)->firstOrFail();
        self::assertSame('success', $parsed->status);
        self::assertSame(2, $parsed->total_chunks);
        self::assertSame(2, FileChunks::query()->where('id_file_parsed', $parsed->id)->count());
    }

    public function test_command_returns_failure_when_any_parse_fails(): void
    {
        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);

        File::query()->create([
            'file_src' => 'broken.pdf',
            'id_file_category' => $category->id,
        ]);

        Http::fake([
            'http://fastapi.test/docparser/parse-path-sync' => Http::response(['document_name' => 'broken.pdf'], 200),
        ]);

        $this->artisan('shared:documents:parse-now')
            ->expectsOutputToContain('failed files: 1')
            ->assertExitCode(1);
    }

    /**
     * @return array<string, mixed>
     */
    private function successPayload(): array
    {
        return [
            'document_name' => 'pending.pdf',
            'source_file' => '/storage/app/documents/kurikulum/pending.pdf',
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
