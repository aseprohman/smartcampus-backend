<?php

namespace Tests\Feature\Http;

use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

final class OpenApiSwaggerRoutesTest extends TestCase
{
    private string $outputDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->outputDir = sys_get_temp_dir().'/docsapi-routes-'.bin2hex(random_bytes(6));
        $filesystem = new Filesystem();
        $filesystem->ensureDirectoryExists($this->outputDir);
        $filesystem->put($this->outputDir.'/Master.openapi.json', json_encode([
            'openapi' => '3.1.0',
            'info' => ['title' => 'Master API', 'version' => '1.0.0'],
            'paths' => new \stdClass(),
        ], JSON_PRETTY_PRINT));
        $filesystem->put($this->outputDir.'/IAM.openapi.json', json_encode([
            'openapi' => '3.1.0',
            'info' => ['title' => 'IAM API', 'version' => '1.0.0'],
            'paths' => new \stdClass(),
        ], JSON_PRETTY_PRINT));
        $filesystem->put($this->outputDir.'/smartkampus.openapi.json', json_encode([
            'openapi' => '3.1.0',
            'info' => ['title' => 'Smartkampus API', 'version' => '1.0.0'],
            'paths' => new \stdClass(),
        ], JSON_PRETTY_PRINT));

        config()->set('openapi-generator.default_output_path', $this->outputDir);
    }

    public function test_docs_root_lists_modules_from_available_spec_files(): void
    {
        $this->get('/docs')
            ->assertOk()
            ->assertSee('Master')
            ->assertSee('IAM')
            ->assertSee('Smartkampus')
            ->assertSee('/docs/Master', false)
            ->assertSee('/docs/IAM', false)
            ->assertSee('/docs/smartkampus', false);
    }

    public function test_docs_module_route_renders_swagger_ui_with_new_spec_url(): void
    {
        $response = $this->get('/docs/Master');

        $response->assertOk()
            ->assertSee('swagger-ui', false)
            ->assertSee(json_encode(route('superapps.openapi.spec', ['module' => 'Master'])), false);
    }

    public function test_docs_spec_route_serves_openapi_file(): void
    {
        $response = $this->get('/docs/spec/Master');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/json; charset=UTF-8');

        $file = $response->baseResponse->getFile();
        self::assertSame($this->outputDir.'/Master.openapi.json', $file->getPathname());
    }

    public function test_docs_spec_route_serves_merged_openapi_file(): void
    {
        $response = $this->get('/docs/spec/smartkampus');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/json; charset=UTF-8');

        $file = $response->baseResponse->getFile();
        self::assertSame($this->outputDir.'/smartkampus.openapi.json', $file->getPathname());
    }

    public function test_legacy_docs_api_route_is_not_available(): void
    {
        $this->get('/docs/api/master')->assertNotFound();
        $this->get('/docs/api/spec/master')->assertNotFound();
    }

    protected function tearDown(): void
    {
        (new Filesystem())->deleteDirectory($this->outputDir);

        parent::tearDown();
    }
}
