<?php

namespace Tests\Unit;

use Illuminate\Http\UploadedFile;
use Tests\TestCase;

final class ValidationMessageTranslatorTest extends TestCase
{
    public function test_string_max_rule_uses_character_message(): void
    {
        $validator = validator(
            ['tinggi_badan' => '123'],
            ['tinggi_badan' => ['string', 'max:2']]
        );

        self::assertTrue($validator->fails());
        self::assertSame('tinggi badan maksimal 2 karakter', $validator->errors()->first('tinggi_badan'));
    }

    public function test_numeric_max_rule_uses_numeric_message(): void
    {
        $validator = validator(
            ['tinggi_badan' => 123],
            ['tinggi_badan' => ['integer', 'max:2']]
        );

        self::assertTrue($validator->fails());
        self::assertSame('tinggi badan maksimal 2', $validator->errors()->first('tinggi_badan'));
    }

    public function test_mimes_rule_uses_clear_file_format_message(): void
    {
        $validator = validator(
            ['berkas' => UploadedFile::fake()->create('contoh.txt', 10, 'text/plain')],
            ['berkas' => ['file', 'mimes:pdf,png']]
        );

        self::assertTrue($validator->fails());
        self::assertSame('berkas harus memiliki format: pdf, png', $validator->errors()->first('berkas'));
    }
}
