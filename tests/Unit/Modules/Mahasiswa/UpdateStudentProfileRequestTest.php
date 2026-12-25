<?php

namespace Tests\Unit\Modules\Mahasiswa;

use App\Modules\Mahasiswa\Presentation\Http\Requests\SelfService\UpdateStudentProfileRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class UpdateStudentProfileRequestTest extends TestCase
{
    public function test_institutional_fields_are_prohibited(): void
    {
        $rules = (new UpdateStudentProfileRequest())->rules();

        self::assertContains('required', $rules['student_key']);

        foreach (['nim', 'nama_lengkap', 'id_prodi', 'id_status_mahasiswa', 'id_dosen_wali', 'id_feeder'] as $field) {
            self::assertContains('prohibited', $rules[$field]);
        }

        $validator = Validator::make([
            'student_key' => 'encrypted',
            'nim' => 'NIM-BARU-TIDAK-DIIZINKAN',
        ], $rules);

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('nim', $validator->errors()->toArray());
    }
}
