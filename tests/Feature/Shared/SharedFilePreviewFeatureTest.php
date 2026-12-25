<?php

namespace Tests\Feature\Shared;

use App\Core\Shared\Support\Codec\PathPreviewCodec;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class SharedFilePreviewFeatureTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('filesystems.default', 'minio');
        Storage::fake('minio');
    }

    public function test_it_streams_the_original_file_for_ori_mode(): void
    {
        $codec = new PathPreviewCodec;
        $path = 'logo/preview.txt';
        Storage::disk('minio')->put($path, 'preview-content');

        $response = $this->get('/api/shared/preview/'.$codec->encodePath($path).'?mode=ori');

        $response->assertOk()
            ->assertStreamed()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

        self::assertSame('preview-content', $response->streamedContent());
    }

    public function test_it_returns_a_thumbnail_for_image_files(): void
    {
        $codec = new PathPreviewCodec;
        $path = 'logo/preview-image.png';

        Storage::disk('minio')->put(
            $path,
            UploadedFile::fake()->image('preview-image.png', 1200, 800)->getContent()
        );

        $response = $this->get('/api/shared/preview/'.$codec->encodePath($path).'?mode=thumb');

        $response->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $size = getimagesizefromstring($response->getContent());

        self::assertIsArray($size);
        self::assertLessThanOrEqual(320, $size[0]);
        self::assertLessThanOrEqual(320, $size[1]);
    }

    public function test_it_falls_back_to_the_original_file_for_non_images_in_thumb_mode(): void
    {
        $codec = new PathPreviewCodec;
        $path = 'documents/example.txt';
        Storage::disk('minio')->put($path, 'plain-text');

        $response = $this->get('/api/shared/preview/'.$codec->encodePath($path).'?mode=thumb');

        $response->assertOk()
            ->assertStreamed()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

        self::assertSame('plain-text', $response->streamedContent());
    }

    public function test_it_returns_validation_error_for_invalid_mode(): void
    {
        $codec = new PathPreviewCodec;

        $response = $this->get('/api/shared/preview/'.$codec->encodePath('logo/example.png').'?mode=foo');

        $response->assertStatus(422);
    }

    public function test_it_returns_not_found_for_invalid_token(): void
    {
        $response = $this->get('/api/shared/preview/invalid-token?mode=ori');

        $response->assertNotFound();
    }

    public function test_it_returns_not_found_for_dangerous_decoded_paths(): void
    {
        $token = 'skp1.eyJwIjoiLi4vc2VjcmV0cy50eHQifQ';

        $response = $this->get('/api/shared/preview/'.$token.'?mode=ori');

        $response->assertNotFound();
    }
}
