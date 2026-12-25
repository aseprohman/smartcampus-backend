<?php

namespace Tests\Unit;

use App\Modules\Mahasiswa\Presentation\Http\Requests\SelfService\StudentActivityRequest;
use Tests\TestCase;

final class StudentActivityRequestTest extends TestCase
{
    public function test_self_service_activity_request_uses_student_key_without_accepting_student_id_or_status(): void
    {
        $request = StudentActivityRequest::create('/api/mahasiswa/me/activities', 'POST');
        $request->setRouteResolver(fn () => new class
        {
            public function getActionMethod(): string
            {
                return 'store';
            }
        });

        $rules = $request->rules();

        self::assertArrayHasKey('student_key', $rules);
        self::assertArrayNotHasKey('id_mahasiswa', $rules);
        self::assertArrayNotHasKey('id_prodi', $rules);
        self::assertArrayNotHasKey('status', $rules);
        self::assertArrayNotHasKey('is_approved', $rules);
    }
}
