<?php

namespace Tests\Unit;

use App\Modules\Mahasiswa\Presentation\Http\Requests\SelfService\StudentPaymentOrderRequest;
use PHPUnit\Framework\TestCase;

final class StudentPaymentOrderRequestTest extends TestCase
{
    public function test_request_accepts_only_student_key_channel_and_component_amounts(): void
    {
        $rules = (new StudentPaymentOrderRequest)->rules();

        self::assertArrayHasKey('student_key', $rules);
        self::assertArrayHasKey('id_payment_channel', $rules);
        self::assertArrayHasKey('komponen.*.id_komponen_biaya', $rules);
        self::assertArrayHasKey('komponen.*.jumlah_bayar', $rules);
        self::assertArrayNotHasKey('id_mahasiswa_account', $rules);
        self::assertArrayNotHasKey('id_tahun_akademik', $rules);
        self::assertArrayNotHasKey('transaction_id', $rules);
    }
}
