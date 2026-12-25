<?php

namespace Tests\Unit;

use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\PrepareProgramKuliahRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class PrepareProgramKuliahRequestTest extends TestCase
{
    public function test_validated_payload_contains_cast_identifiers(): void
    {
        $request = new PrepareProgramKuliahRequest;
        $validator = Validator::make([
            'id_program_kuliah' => '12',
            'id_tahun_akademik' => '57',
        ], $request->rules());
        $request->setValidator($validator);

        self::assertFalse($validator->fails());
        self::assertSame([
            'id_program_kuliah' => 12,
            'id_tahun_akademik' => 57,
        ], $request->validatedPayload());
    }
}
