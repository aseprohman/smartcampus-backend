<?php

namespace Tests\Unit;

use Illuminate\Filesystem\Filesystem;
use Superapps\OpenApiGenerator\Services\OpenApiWriter;
use Tests\TestCase;

final class OpenApiWriterTest extends TestCase
{
    private string $outputDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->outputDir = sys_get_temp_dir().'/openapi-writer-'.bin2hex(random_bytes(6));
    }

    public function test_it_preserves_manual_operation_fields_when_rewriting_existing_spec_without_update_flag(): void
    {
        config()->set('openapi-generator.preserve_manual_fields_on_update', ['summary', 'description']);

        $writer = app(OpenApiWriter::class);
        $filesystem = app(Filesystem::class);

        $existing = [
            'openapi' => '3.1.0',
            'paths' => [
                '/api/iam/permissions' => [
                    'get' => [
                        'summary' => 'Summary manual',
                        'description' => 'Description manual',
                    ],
                ],
            ],
        ];

        $fresh = [
            'openapi' => '3.1.0',
            'paths' => [
                '/api/iam/permissions' => [
                    'get' => [
                        'summary' => 'Generated summary',
                        'description' => 'Generated description',
                        'operationId' => 'IAM_get_api_iam_permissions_index',
                    ],
                ],
            ],
        ];

        $filesystem->ensureDirectoryExists($this->outputDir);
        $filesystem->put($this->outputDir.'/i-a-m.openapi.json', json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $path = $writer->write('IAM', $fresh, $this->outputDir, 'json', false);

        $written = json_decode($filesystem->get($path), true);

        self::assertSame($this->outputDir.'/IAM.openapi.json', $path);
        self::assertFileDoesNotExist($this->outputDir.'/i-a-m.openapi.json');
        self::assertSame('Summary manual', $written['paths']['/api/iam/permissions']['get']['summary']);
        self::assertSame('Description manual', $written['paths']['/api/iam/permissions']['get']['description']);
        self::assertSame('IAM_get_api_iam_permissions_index', $written['paths']['/api/iam/permissions']['get']['operationId']);
        self::assertFileDoesNotExist($path.'.tmp');
    }

    protected function tearDown(): void
    {
        app(Filesystem::class)->deleteDirectory($this->outputDir);

        parent::tearDown();
    }
}
