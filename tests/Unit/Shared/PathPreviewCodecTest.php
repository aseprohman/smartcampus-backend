<?php

namespace Tests\Unit\Shared;

use App\Core\Application\Exceptions\NotFoundException;
use App\Core\Shared\Support\Codec\PathPreviewCodec;
use Tests\TestCase;

final class PathPreviewCodecTest extends TestCase
{
    public function test_it_round_trips_a_storage_object_path(): void
    {
        $codec = new PathPreviewCodec;

        $token = $codec->encodePath('logo/example-image.png');

        self::assertSame('logo/example-image.png', $codec->decodePath($token));
    }

    public function test_it_round_trips_a_storage_object_path_with_an_encryption_token(): void
    {
        $codec = new PathPreviewCodec;

        $token = $codec->encodePath('logo/example-image.png', 'preview-secret-token');

        self::assertSame(
            'logo/example-image.png',
            $codec->decodePath($token, 'preview-secret-token')
        );
    }

    public function test_it_generates_the_expected_portable_fixture_token(): void
    {
        $codec = new PathPreviewCodec;

        self::assertSame(
            'sm4rtc4mpus.eyJwIjoibG9nby9leGFtcGxlLWltYWdlLnBuZyJ9',
            $codec->encodePath('logo/example-image.png')
        );
    }

    public function test_it_rejects_traversal_segments(): void
    {
        $codec = new PathPreviewCodec;

        $this->expectException(NotFoundException::class);

        $codec->encodePath('../secrets.txt');
    }

    public function test_it_rejects_invalid_tokens(): void
    {
        $codec = new PathPreviewCodec;

        $this->expectException(NotFoundException::class);

        $codec->decodePath('invalid-token');
    }

    public function test_it_rejects_an_encrypted_token_when_the_secret_is_wrong(): void
    {
        $codec = new PathPreviewCodec;

        $token = $codec->encodePath('logo/example-image.png', 'preview-secret-token');

        $this->expectException(NotFoundException::class);

        $codec->decodePath($token, 'wrong-secret-token');
    }
}
