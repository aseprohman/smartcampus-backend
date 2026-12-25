<?php

namespace Tests\Unit\Shared;

use App\Core\Infrastructure\Database\DatabaseTransactionManager;
use App\Modules\Shared\Application\Jobs\ParseDocumentFileJob;
use App\Modules\Shared\Application\Services\DocumentParsingService;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\FileCategory;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\FileParsed;
use Illuminate\Support\Facades\Http;
use Tests\Support\SharedDocumentsDatabase;
use Tests\TestCase;

final class ParseDocumentFileJobTest extends TestCase
{
    use SharedDocumentsDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSharedDocumentsDatabase();
        config()->set('documents.parser.base_url', 'http://fastapi.test/docparser');
    }

    protected function tearDown(): void
    {
        $this->tearDownSharedDocumentsDatabase();

        parent::tearDown();
    }

    public function test_job_skips_when_file_is_already_successfully_parsed(): void
    {
        $category = FileCategory::query()->create([
            'category' => 'Kurikulum',
            'path' => '/storage/app/documents/kurikulum',
            'need_parse' => true,
        ]);
        $file = File::query()->create([
            'file_src' => 'skip.pdf',
            'id_file_category' => $category->id,
        ]);
        FileParsed::query()->create([
            'id_file' => $file->id,
            'status' => 'success',
            'doc_id' => '0116f0ab-e1fb-4a8c-b25f-4640d8693815',
        ]);

        Http::fake();

        $job = new ParseDocumentFileJob($file->id, 'corr-1');
        $job->handle(new DocumentParsingService(new DatabaseTransactionManager()));

        Http::assertNothingSent();
        self::assertSame(1, FileParsed::query()->where('id_file', $file->id)->count());
    }

    public function test_job_timeout_has_buffer_above_parser_timeout_and_uses_single_queue_try(): void
    {
        $job = new ParseDocumentFileJob(1, 'corr-2');

        self::assertSame(1, $job->tries);
        self::assertGreaterThan((int) config('documents.parser.timeout', 300), $job->timeout);
        self::assertSame(360, $job->timeout);
    }
}
