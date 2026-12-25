<?php

namespace Tests\Unit;

use App\Modules\Keuangan\Presentation\Http\Requests\Tagihan\StorePembayaranBiayaRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class StorePembayaranBiayaRequestTest extends TestCase
{
    public function test_single_mode_requires_semester_and_positive_unique_components(): void
    {
        $validator = Validator::make([
            'mode' => 'single',
            'tgl_bayar' => now()->toDateString(),
            'komponen' => [
                ['id_komponen_biaya' => 1, 'jumlah_bayar' => 0],
                ['id_komponen_biaya' => 1, 'jumlah_bayar' => 10_000],
            ],
        ], (new StorePembayaranBiayaRequest)->rules());

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('id_tahun_akademik', $validator->errors()->toArray());
        self::assertArrayHasKey('komponen.0.jumlah_bayar', $validator->errors()->toArray());
        self::assertArrayHasKey('komponen.1.id_komponen_biaya', $validator->errors()->toArray());
    }

    public function test_proof_is_optional_and_multi_mode_does_not_require_semester_rule(): void
    {
        $rules = (new StorePembayaranBiayaRequest)->rules();

        self::assertContains('nullable', $rules['bukti_bayar']);
        self::assertContains('required_if:mode,single', $rules['id_tahun_akademik']);
        self::assertSame(['jpg', 'jpeg', 'png'], explode(',', str_replace('mimes:', '', $rules['bukti_bayar'][3])));
    }
}
