<?php

namespace Tests\Unit\Modules\Mahasiswa;

use App\Modules\Mahasiswa\Application\Services\SelfService\StudentKeyCodec;
use App\Modules\Mahasiswa\Application\Services\SelfService\ResolveStudentContextService;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;
use Tests\TestCase;

final class StudentKeyCodecTest extends TestCase
{
    public function test_it_decrypts_a_web_crypto_compatible_aes_gcm_token(): void
    {
        config()->set('student-portal.student_key_secret', 'test-student-secret');

        self::assertSame(
            '42',
            app(StudentKeyCodec::class)->decrypt('AAECAwQFBgcICQoLr9wgDjuRRaE6QAGJccir5FoP'),
        );
    }

    public function test_it_rejects_a_malformed_token(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(StudentKeyCodec::class)->decrypt('not-a-valid-token');
    }

    public function test_resolver_rejects_a_key_owned_by_another_authenticated_user(): void
    {
        config()->set('student-portal.student_key_secret', 'test-student-secret');
        $this->expectException(AuthorizationException::class);

        app(ResolveStudentContextService::class)->resolveStudentId(
            'AAECAwQFBgcICQoLr9wgDjuRRaE6QAGJccir5FoP',
            43,
        );
    }

    public function test_resolver_rejects_an_authenticated_user_without_a_student_mapping(): void
    {
        config()->set('student-portal.student_key_secret', 'test-student-secret');
        $this->expectException(AuthorizationException::class);

        app(ResolveStudentContextService::class)->resolveStudentId(
            'AAECAwQFBgcICQoLotcP7tMc6ccA5HOGwdXukZKi5nMLEyaj4g',
            999999999,
        );
    }
}
