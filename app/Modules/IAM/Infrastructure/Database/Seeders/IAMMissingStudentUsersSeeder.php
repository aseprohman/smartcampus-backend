<?php

namespace App\Modules\IAM\Infrastructure\Database\Seeders;

use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserProfiles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsersMapping;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

final class IAMMissingStudentUsersSeeder extends Seeder
{
    private const DEFAULT_PASSWORD = 'rahasia';

    private const LOCK_NAME = 'iam:students:create-missing-users';

    public function run(int $studyProgramId, int $cohortYear): void
    {
        $this->ensureRequiredTablesExist();
        $this->validateBatch($studyProgramId, $cohortYear);
        $lockName = self::LOCK_NAME.":{$studyProgramId}:{$cohortYear}";
        $this->acquireLock($lockName);

        try {

        $studentRole = IamRoles::query()
            ->where('code', 'student')
            ->where('status', 'active')
            ->first();

        if (! $studentRole) {
            throw new RuntimeException('Active IAM role student was not found.');
        }

        $passwordPolicyId = IamPasswordPolicies::query()
            ->where('status', 'active')
            ->orderByDesc('is_default')
            ->value('id');

        if (! $passwordPolicyId) {
            throw new RuntimeException('Active IAM password policy was not found.');
        }

        $students = DB::table('mahasiswa as student')
            ->useWritePdo()
            ->leftJoin('hr_biodata as biodata', 'biodata.id', '=', 'student.id_hr_biodata')
            ->join('m_tahun_akademik as intake_period', 'intake_period.id', '=', 'student.id_periode_masuk')
            ->leftJoin('iam_users_mapping as mapping', 'mapping.id_mahasiswa', '=', 'student.id')
            ->where('student.id_prodi', $studyProgramId)
            ->where('intake_period.tahun_1', $cohortYear)
            ->whereNull('student.deleted_at')
            ->whereNull('mapping.id')
            ->select([
                'student.id',
                'student.nim',
                'biodata.nama_lengkap',
                DB::raw('NULL::text as email'),
            ])
            ->orderBy('student.id')
            ->get();

        $created = 0;
        $linked = 0;

        foreach ($students as $student) {
            DB::transaction(function () use ($student, $studentRole, $passwordPolicyId, &$created, &$linked): void {
                if (DB::table('iam_users_mapping')->useWritePdo()->where('id_mahasiswa', $student->id)->exists()) {
                    return;
                }

                $preferredUsername = $this->normalizeUsername($student->nim, (int) $student->id);
                $existingUser = DB::table('iam_users')
                    ->useWritePdo()
                    ->whereRaw('LOWER(username) = ?', [Str::lower($preferredUsername)])
                    ->first(['id', 'user_type']);

                if ($existingUser && $existingUser->user_type === 'student') {
                    $existingMapping = DB::table('iam_users_mapping')
                        ->useWritePdo()
                        ->where('id_iam_users', $existingUser->id)
                        ->first(['id', 'id_mahasiswa']);

                    if (! $existingMapping || $existingMapping->id_mahasiswa === null) {
                        $this->completeExistingStudentIdentity(
                            (int) $existingUser->id,
                            (int) $student->id,
                            (int) $studentRole->id,
                            (string) ($student->nama_lengkap ?: $student->nim ?: $preferredUsername),
                            $existingMapping?->id,
                        );
                        $linked++;

                        return;
                    }
                }

                $username = $this->uniqueUsername($student->nim, (int) $student->id);
                $email = $this->uniqueEmail($student->email, $username, (int) $student->id);
                $fullName = trim((string) ($student->nama_lengkap ?: $student->nim ?: $username));
                [$firstName, $lastName] = $this->splitName($fullName);

                $user = new IamUsers();
                $user->username = $username;
                $user->email = $email;
                $user->password_hash = Hash::make(self::DEFAULT_PASSWORD);
                $user->status = 'active';
                $user->user_type = 'student';
                $user->is_system = false;
                $user->is_assignable = true;
                $user->id_iam_password_policies = $passwordPolicyId;
                $user->must_change_password = false;
                $user->email_verified_at = now();
                $user->metadata = [
                    'created_via' => 'iam_missing_student_users_seeder',
                    'role_code' => 'student',
                    'nim' => $student->nim,
                ];
                $user->save();

                $profile = new IamUserProfiles();
                $profile->id_iam_users = $user->id;
                $profile->full_name = $fullName;
                $profile->first_name = $firstName;
                $profile->last_name = $lastName;
                $profile->locale = config('app.locale', 'id');
                $profile->timezone = config('app.timezone', 'Asia/Jakarta');
                $profile->save();

                $userRole = new IamUserRoles();
                $userRole->id_iam_users = $user->id;
                $userRole->id_iam_roles = $studentRole->id;
                $userRole->save();

                $mapping = new IamUsersMapping();
                $mapping->id_iam_users = $user->id;
                $mapping->id_mahasiswa = $student->id;
                $mapping->save();

                $created++;
            });
        }

        $this->command?->info(
            "Prodi {$studyProgramId}, angkatan {$cohortYear}: created {$created} IAM account(s) and linked {$linked} existing student account(s).",
        );
        } finally {
            $this->releaseLock($lockName);
        }
    }

    private function validateBatch(int $studyProgramId, int $cohortYear): void
    {
        if (! DB::table('m_prodi')->useWritePdo()
            ->where('id', $studyProgramId)
            ->whereNull('deleted_at')
            ->exists()) {
            throw new RuntimeException("Program studi {$studyProgramId} was not found.");
        }

        if (! DB::table('m_tahun_akademik')->useWritePdo()
            ->where('tahun_1', $cohortYear)
            ->whereNull('deleted_at')
            ->exists()) {
            throw new RuntimeException("Tahun angkatan {$cohortYear} was not found in academic periods.");
        }
    }

    private function acquireLock(string $lockName): void
    {
        $result = DB::selectOne(
            'SELECT pg_try_advisory_lock(hashtext(?)) AS acquired',
            [$lockName],
        );

        $acquired = $result?->acquired ?? false;

        if (! in_array($acquired, [true, 1, '1', 't', 'true'], true)) {
            throw new RuntimeException(
                'Student IAM synchronization for this study program and cohort is already running.',
            );
        }
    }

    private function releaseLock(string $lockName): void
    {
        DB::selectOne(
            'SELECT pg_advisory_unlock(hashtext(?)) AS released',
            [$lockName],
        );
    }

    private function ensureRequiredTablesExist(): void
    {
        foreach ([
            'mahasiswa',
            'hr_biodata',
            'm_prodi',
            'm_tahun_akademik',
            'iam_users',
            'iam_user_profiles',
            'iam_roles',
            'iam_user_roles',
            'iam_users_mapping',
            'iam_password_policies',
        ] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Required table {$table} does not exist.");
            }
        }
    }

    private function uniqueUsername(?string $nim, int $studentId): string
    {
        $base = $this->normalizeUsername($nim, $studentId);
        $candidate = $base;

        while (DB::table('iam_users')->useWritePdo()->whereRaw('LOWER(username) = ?', [Str::lower($candidate)])->exists()) {
            $tail = ".{$studentId}.".Str::lower(Str::uuid()->toString());
            $candidate = Str::limit($base, 64 - strlen($tail), '').$tail;
        }

        return $candidate;
    }

    private function normalizeUsername(?string $nim, int $studentId): string
    {
        $base = Str::lower(trim((string) $nim));
        $base = preg_replace('/[^a-z0-9._-]+/', '-', $base) ?: '';
        $base = trim($base, '.-_');

        if (strlen($base) < 3) {
            $base = "student.{$studentId}";
        }

        return Str::limit($base, 55, '');
    }

    private function completeExistingStudentIdentity(
        int $userId,
        int $studentId,
        int $roleId,
        string $fullName,
        ?int $mappingId,
    ): void {
        if (! DB::table('iam_user_profiles')->useWritePdo()->where('id_iam_users', $userId)->exists()) {
            [$firstName, $lastName] = $this->splitName(trim($fullName));
            $profile = new IamUserProfiles();
            $profile->id_iam_users = $userId;
            $profile->full_name = trim($fullName);
            $profile->first_name = $firstName;
            $profile->last_name = $lastName;
            $profile->locale = config('app.locale', 'id');
            $profile->timezone = config('app.timezone', 'Asia/Jakarta');
            $profile->save();
        }

        if (! DB::table('iam_user_roles')->useWritePdo()
            ->where('id_iam_users', $userId)
            ->where('id_iam_roles', $roleId)
            ->exists()) {
            $userRole = new IamUserRoles();
            $userRole->id_iam_users = $userId;
            $userRole->id_iam_roles = $roleId;
            $userRole->save();
        }

        if ($mappingId !== null) {
            DB::table('iam_users_mapping')->where('id', $mappingId)->update([
                'id_mahasiswa' => $studentId,
                'updated_at' => now(),
            ]);

            return;
        }

        $mapping = new IamUsersMapping();
        $mapping->id_iam_users = $userId;
        $mapping->id_mahasiswa = $studentId;
        $mapping->save();
    }

    private function uniqueEmail(?string $email, string $username, int $studentId): string
    {
        $candidate = Str::lower(trim((string) $email));

        if (filter_var($candidate, FILTER_VALIDATE_EMAIL)
            && ! DB::table('iam_users')->useWritePdo()->whereRaw('LOWER(email) = ?', [$candidate])->exists()) {
            return $candidate;
        }

        $uniqueToken = Str::lower(Str::uuid()->toString());
        $localPart = Str::limit($username, 40, '').".{$studentId}.{$uniqueToken}";

        return "{$localPart}@student.local.test";
    }

    /** @return array{0: string, 1: string|null} */
    private function splitName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName), 2) ?: [];

        return [
            $parts[0] ?? $fullName,
            isset($parts[1]) && $parts[1] !== '' ? $parts[1] : null,
        ];
    }
}
