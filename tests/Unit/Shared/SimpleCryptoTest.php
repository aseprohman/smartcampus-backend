<?php

namespace Tests\Unit\Shared;

use App\Core\Application\Exceptions\NotFoundException;
use App\Core\Shared\Support\Codec\SimpleCrypto;
use Tests\TestCase;

final class SimpleCryptoTest extends TestCase
{
    public function test_it_round_trips_plain_text(): void
    {
        $plainText = 'hello world';

        $token = SimpleCrypto::encrypt($plainText);

        self::assertSame($plainText, SimpleCrypto::decrypt($token));
    }

    public function test_it_generates_url_safe_tokens(): void
    {
        $token = SimpleCrypto::encrypt('hello world');

        self::assertNotEmpty($token);
        self::assertStringNotContainsString('/', $token);
        self::assertStringNotContainsString('+', $token);
        self::assertStringNotContainsString('=', $token);
    }

    public function test_it_rejects_invalid_tokens(): void
    {
        $this->expectException(NotFoundException::class);

        SimpleCrypto::decrypt('invalid-token');
    }
}
