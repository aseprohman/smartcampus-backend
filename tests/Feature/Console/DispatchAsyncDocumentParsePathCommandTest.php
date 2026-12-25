<?php

namespace Tests\Feature\Console;

use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\FileCategory;
use Illuminate\Support\Facades\Http;
use Tests\Support\SharedDocumentsDatabase;
use Tests\TestCase;

final class DispatchAsyncDocumentParsePathCommandTest extends TestCase
{
    use SharedDocumentsDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSharedDocumentsDatabase();
        config()->set('documents.async_dispatch.base_url', 'http://fastapi.test/docparser');
        config()->set('documents.async_dispatch.batch', 50);
        config()->set('documents.async_dispatch.sleep_seconds', 10);
    }

    protected function tearDown(): void
    {
        $this->tearDownSharedDocumentsDatabase();

        parent::tearDown();
    }

    public function test_command_submits_only_pending_async_parse_files(): void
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

        File::query()->create([
            'file_src' => 'processing.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '332407a7-9194-4116-9502-b07f387645e9',
            'completed_parse' => false,
        ]);

        File::query()->create([
            'file_src' => 'ignored.pdf',
            'id_file_category' => $otherCategory->id,
            'doc_id' => '93fc7211-b5fe-4319-b4d0-a65bb2407345',
            'completed_parse' => null,
        ]);

        Http::fake([
            'http://fastapi.test/docparser/parse-path' => Http::response(['status' => 'queued'], 202),
        ]);

        $this->artisan('shared:documents:dispatch-parse-path', ['--once' => true])
            ->expectsOutputToContain('Async parse-path dispatch cycle completed.')
            ->expectsOutputToContain('parseable files: 2')
            ->expectsOutputToContain('pending files: 1')
            ->expectsOutputToContain('submitted files: 1')
            ->expectsOutputToContain('failed files: 0')
            ->expectsOutputToContain('skipped files: 1')
            ->assertExitCode(0);

        self::assertSame(false, $pending->fresh()->completed_parse);
    }

    public function test_command_honors_batch_limit(): void
    {
        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);

        File::query()->create([
            'file_src' => 'first.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
            'completed_parse' => null,
        ]);

        File::query()->create([
            'file_src' => 'second.pdf',
            'id_file_category' => $category->id,
            'doc_id' => '332407a7-9194-4116-9502-b07f387645e9',
            'completed_parse' => null,
        ]);

        Http::fake([
            'http://fastapi.test/docparser/parse-path' => Http::response(['status' => 'queued'], 202),
        ]);

        $this->artisan('shared:documents:dispatch-parse-path', ['--once' => true, '--batch' => 1])
            ->expectsOutputToContain('pending files: 1')
            ->expectsOutputToContain('submitted files: 1')
            ->assertExitCode(0);

        self::assertSame(1, File::query()->where('completed_parse', false)->count());
        self::assertSame(1, File::query()->whereNull('completed_parse')->count());
    }
}
