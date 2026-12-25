<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Domain\Support\StudentRoleAccessPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StudentRoleAccessPolicyTest extends TestCase
{
    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function accessCases(): array
    {
        return [
            'student self-service read' => ['mahasiswa.me.profile.show', 'GET', true],
            'student self-service write' => ['mahasiswa.me.profile.update', 'PATCH', true],
            'survey inbox' => ['survey.my_surveys.index', 'GET', true],
            'survey authenticated start' => ['survey.my_surveys.start', 'POST', true],
            'academic index' => ['akademik.jadwal.kelas.index', 'GET', true],
            'academic widget' => ['akademik.jadwal.kelas.widget', 'GET', true],
            'academic mutation' => ['akademik.jadwal.kelas.update', 'PUT', false],
            'reference show' => ['master.referensi.hari.show', 'GET', true],
            'reference mutation' => ['master.referensi.hari.store', 'POST', false],
            'unrelated read' => ['iam.user.index', 'GET', false],
            'legacy logout' => ['iam.auth.logout', 'POST', false],
        ];
    }

    #[DataProvider('accessCases')]
    public function test_student_permission_boundary(string $code, string $method, bool $expected): void
    {
        self::assertSame($expected, StudentRoleAccessPolicy::allows($code, $method));
    }
}
