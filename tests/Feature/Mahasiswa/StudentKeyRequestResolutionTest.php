<?php

namespace Tests\Feature\Mahasiswa;

use App\Modules\Mahasiswa\Presentation\Http\Requests\SelfService\StudentKeyRequest;
use ReflectionClass;
use Tests\TestCase;

final class StudentKeyRequestResolutionTest extends TestCase
{
    public function test_student_key_request_is_instantiable(): void
    {
        $requestClass = new ReflectionClass(StudentKeyRequest::class);

        self::assertTrue($requestClass->isInstantiable());
        self::assertInstanceOf(StudentKeyRequest::class, $requestClass->newInstance());
    }

    public function test_student_key_request_keeps_the_student_key_validation_contract(): void
    {
        $request = new StudentKeyRequest();

        self::assertSame(
            ['required', 'string', 'max:2048'],
            $request->rules()['student_key'],
        );
    }
}
