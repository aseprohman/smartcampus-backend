<?php

namespace Tests\Modules\IAM\Feature\Commands;

use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\Mahasiswa\Infrastructure\Eloquent\Profil\Mahasiswa;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class CreateStudentUserCommandTest extends IamFeatureTestCase
{
    public function test_command_creates_and_maps_student_user(): void
    {
        $role = IamRoles::query()->firstOrCreate(
            ['code' => 'student'],
            [
                'name' => 'Student',
                'status' => 'active',
                'is_system' => true,
                'is_assignable' => true,
                'metadata' => ['tier' => 'academic'],
            ]
        );
        $role->status = 'active';
        $role->save();

        $nim = 'TST'.Str::upper(Str::random(12));
        $student = Mahasiswa::query()->create([
            'nim' => $nim,
            'id_program_kuliah' => DB::table('program_kuliah')->value('id'),
            'id_status_mahasiswa' => DB::table('m_status_mahasiswa')->value('id'),
            'id_prodi' => DB::table('m_prodi')->value('id'),
            'is_active' => true,
        ]);

        $this->artisan('iam:user:create-student', [
            'nim' => $nim,
            '--password' => 'StudentSecret123',
        ])
            ->expectsOutputToContain('Akun IAM mahasiswa berhasil dibuat.')
            ->expectsOutputToContain('mahasiswa_id: '.(string) $student->getKey())
            ->expectsOutputToContain('nim/username: '.Str::lower($nim))
            ->expectsOutputToContain('role: student')
            ->assertSuccessful();

        self::assertSame('student', $role->code);
        self::assertSame($nim, $student->nim);
    }

    public function test_command_rejects_unknown_nim(): void
    {
        $nim = 'MISSING'.Str::upper(Str::random(10));

        $this->artisan('iam:user:create-student', [
            'nim' => $nim,
            '--password' => 'StudentSecret123',
        ])
            ->expectsOutputToContain(sprintf('Mahasiswa dengan NIM "%s" tidak ditemukan.', $nim))
            ->assertFailed();
    }
}
