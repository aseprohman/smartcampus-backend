<?php

namespace Tests\Unit;

use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\GenerateJadwalRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class GenerateJadwalRequestTest extends TestCase
{
    public function test_expected_payload_is_valid(): void
    {
        $payload = [
            'id_program_kuliah' => [215, 227, 214, 212, 223, 219, 221],
            'id_tahun_akademik' => 55,
            'replace_existing' => false,
        ];
        $request = new GenerateJadwalRequest;
        $validator = Validator::make($payload, $request->rules());
        $request->setValidator($validator);

        self::assertFalse($validator->fails());
        self::assertSame($payload, $request->validatedPayload());
    }

    /** @param  array<string, mixed>  $payload */
    #[DataProvider('invalidPayloadProvider')]
    public function test_invalid_payload_is_rejected(array $payload): void
    {
        $validator = Validator::make($payload, (new GenerateJadwalRequest)->rules());

        self::assertTrue($validator->fails());
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidPayloadProvider(): iterable
    {
        yield 'empty program list' => [[
            'id_program_kuliah' => [],
            'id_tahun_akademik' => 55,
            'replace_existing' => false,
        ]];

        yield 'duplicate program IDs' => [[
            'id_program_kuliah' => [215, 215],
            'id_tahun_akademik' => 55,
            'replace_existing' => false,
        ]];

        yield 'invalid academic year' => [[
            'id_program_kuliah' => [215],
            'id_tahun_akademik' => 0,
            'replace_existing' => false,
        ]];

        yield 'missing replacement flag' => [[
            'id_program_kuliah' => [215],
            'id_tahun_akademik' => 55,
        ]];
    }
}
