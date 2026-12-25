<?php

namespace App\Modules\IAM\Application\Services;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserProfiles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsersMapping;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

final readonly class MeteorologyLmsIdentityReadinessService
{
    private const CURRICULUM_ID = 84;

    private const ACADEMIC_PERIOD_ID = 55;

    private const LECTURER_ROLE_ID = 2;

    private const STUDENT_ROLE_ID = 3;

    private const EXPECTED_LECTURERS = 53;

    private const EXPECTED_STUDENTS = 1031;

    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
    ) {}

    /** @return array<string, int|bool> */
    public function prepare(?string $password, bool $dryRun = false): array
    {
        $students = $this->students();
        $lecturers = $this->lecturers();
        $this->assertRoles();
        $this->assertIdentityCoverage($students, $lecturers);

        if ($dryRun) {
            return [
                'dry_run' => true,
                'students' => $students->count(),
                'lecturers' => $lecturers->count(),
                'accounts' => $students->count() + $lecturers->count(),
                'lms_rows_changed' => 0,
            ];
        }

        if ($password === null || $password === '') {
            throw new RuntimeException('Password development wajib diisi.');
        }

        $passwordHash = Hash::make($password);
        $result = $this->transactions->run(function () use ($students, $lecturers, $password, $passwordHash): array {
            $verifiedPasswordHashes = [];
            $result = [
                'dry_run' => false,
                'users_created' => 0,
                'users_updated' => 0,
                'profiles_created' => 0,
                'profiles_updated' => 0,
                'mappings_created' => 0,
                'mappings_updated' => 0,
                'roles_assigned' => 0,
                'passwords_already_matched' => 0,
                'student_accounts' => 0,
                'lecturer_accounts' => 0,
                'lms_rows_changed' => 0,
            ];

            foreach ($students as $student) {
                $this->syncIdentity(
                    identityType: 'student',
                    identityId: (int) $student->id,
                    username: (string) $student->username,
                    email: (string) $student->username.'@student.example.test',
                    fullName: (string) $student->full_name,
                    roleId: self::STUDENT_ROLE_ID,
                    password: $password,
                    passwordHash: $passwordHash,
                    verifiedPasswordHashes: $verifiedPasswordHashes,
                    result: $result,
                );
                $result['student_accounts']++;
            }

            foreach ($lecturers as $lecturer) {
                $this->syncIdentity(
                    identityType: 'lecturer',
                    identityId: (int) $lecturer->id,
                    username: (string) $lecturer->username,
                    email: (string) $lecturer->username.'@lecturer.example.test',
                    fullName: (string) $lecturer->full_name,
                    roleId: self::LECTURER_ROLE_ID,
                    password: $password,
                    passwordHash: $passwordHash,
                    verifiedPasswordHashes: $verifiedPasswordHashes,
                    result: $result,
                );
                $result['lecturer_accounts']++;
            }

            return $result;
        });

        $this->auditLogger->log(
            action: 'iam.development_lms_identities.prepared',
            entityType: 'iam_user_batch',
            entityId: 'meteorology-curriculum-84-period-55',
            after: $result,
            metadata: [
                'curriculum_id' => self::CURRICULUM_ID,
                'academic_period_id' => self::ACADEMIC_PERIOD_ID,
                'credential_mode' => 'shared-development-password',
            ],
            summary: 'Development IAM identities prepared for Meteorology LMS testing',
        );

        return $result;
    }

    /** @return Collection<int, object> */
    private function students(): Collection
    {
        $students = DB::table('mahasiswa as m')
            ->join('hr_biodata as b', 'b.id', '=', 'm.id_hr_biodata')
            ->join('krs_mahasiswa as k', 'k.id_mahasiswa', '=', 'm.id')
            ->join('krs_mahasiswa_matkul as kmm', 'kmm.id_krs_mahasiswa', '=', 'k.id')
            ->join('jadwal_kelas_matkul as j', 'j.id', '=', 'kmm.id_jadwal_kelas_matkul')
            ->join('program_kuliah as pk', function ($join): void {
                $join->on('pk.id', '=', 'j.id_program_kuliah')
                    ->where('pk.id_kurikulum', self::CURRICULUM_ID)
                    ->whereNull('pk.deleted_at');
            })
            ->where('j.id_tahun_akademik', self::ACADEMIC_PERIOD_ID)
            ->where('k.is_approve', true)
            ->where('kmm.is_approve', true)
            ->whereNull('m.deleted_at')
            ->whereNull('b.deleted_at')
            ->whereNull('k.deleted_at')
            ->whereNull('kmm.deleted_at')
            ->whereNull('j.deleted_at')
            ->distinct()
            ->orderBy('m.id')
            ->get([
                'm.id',
                DB::raw('lower(btrim(m.nim)) as username'),
                'b.nama_lengkap as full_name',
            ]);

        if ($students->count() !== self::EXPECTED_STUDENTS) {
            throw new RuntimeException("Diharapkan 1.031 mahasiswa target, ditemukan {$students->count()}.");
        }

        return $students;
    }

    /** @return Collection<int, object> */
    private function lecturers(): Collection
    {
        $lecturers = DB::table('dosen_staff as d')
            ->join('hr_biodata as b', 'b.id', '=', 'd.id_hr_biodata')
            ->join('jadwal_kelas_dosen as jd', 'jd.id_dosen', '=', 'd.id')
            ->join('jadwal_kelas_matkul as j', 'j.id', '=', 'jd.id_jadwal_kelas_matkul')
            ->join('program_kuliah as pk', function ($join): void {
                $join->on('pk.id', '=', 'j.id_program_kuliah')
                    ->where('pk.id_kurikulum', self::CURRICULUM_ID)
                    ->whereNull('pk.deleted_at');
            })
            ->where('j.id_tahun_akademik', self::ACADEMIC_PERIOD_ID)
            ->whereNull('d.deleted_at')
            ->whereNull('b.deleted_at')
            ->whereNull('jd.deleted_at')
            ->whereNull('j.deleted_at')
            ->distinct()
            ->orderBy('d.id')
            ->get([
                'd.id',
                DB::raw("lower(coalesce(nullif(btrim(d.nip), ''), btrim(d.nidn))) as username"),
                'b.nama_lengkap as full_name',
            ]);

        if ($lecturers->count() !== self::EXPECTED_LECTURERS) {
            throw new RuntimeException("Diharapkan 53 dosen target, ditemukan {$lecturers->count()}.");
        }

        return $lecturers;
    }

    private function assertRoles(): void
    {
        $roles = IamRoles::query()
            ->whereIn('id', [self::LECTURER_ROLE_ID, self::STUDENT_ROLE_ID])
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->pluck('code', 'id');

        if ($roles->get(self::LECTURER_ROLE_ID) !== 'lecturer'
            || $roles->get(self::STUDENT_ROLE_ID) !== 'student') {
            throw new RuntimeException('Role IAM lecturer ID 2 atau student ID 3 tidak sesuai.');
        }
    }

    /**
     * @param Collection<int, object> $students
     * @param Collection<int, object> $lecturers
     */
    private function assertIdentityCoverage(Collection $students, Collection $lecturers): void
    {
        $all = $students->concat($lecturers);
        $usernames = $all->pluck('username')->map(fn ($value): string => trim((string) $value));

        if ($usernames->contains('') || $usernames->unique()->count() !== $usernames->count()) {
            throw new RuntimeException('Username target kosong atau tidak unik.');
        }

        foreach ($all as $identity) {
            if (trim((string) $identity->full_name) === '') {
                throw new RuntimeException("Nama lengkap identitas {$identity->id} kosong.");
            }

            if (strlen((string) $identity->username) > 64
                || preg_match('/^[a-z0-9._-]+$/', (string) $identity->username) !== 1) {
                throw new RuntimeException("Username {$identity->username} tidak valid untuk IAM.");
            }
        }
    }

    /** @param array<string, int|bool> $result */
    private function syncIdentity(
        string $identityType,
        int $identityId,
        string $username,
        string $email,
        string $fullName,
        int $roleId,
        string $password,
        string $passwordHash,
        array &$verifiedPasswordHashes,
        array &$result,
    ): void {
        $mappingColumn = $identityType === 'student' ? 'id_mahasiswa' : 'id_dosen_staff';
        $mapping = IamUsersMapping::query()->where($mappingColumn, $identityId)->first();
        $user = $mapping === null
            ? IamUsers::query()->withTrashed()
                ->where(fn ($query) => $query->where('username', $username)->orWhere('email', $email))
                ->first()
            : IamUsers::query()->withTrashed()->find($mapping->id_iam_users);

        if ($user?->trashed()) {
            throw new RuntimeException("Akun IAM target {$username} berada dalam status terhapus.");
        }

        if ($user === null) {
            $user = new IamUsers();
            $result['users_created']++;
        }

        $conflict = IamUsers::query()->withTrashed()
            ->whereKeyNot($user->getKey() ?? 0)
            ->where(fn ($query) => $query->where('username', $username)->orWhere('email', $email))
            ->exists();

        if ($conflict) {
            throw new RuntimeException("Username atau email IAM {$username} sudah digunakan akun lain.");
        }

        $existingPasswordHash = (string) $user->password_hash;
        $passwordMatches = $user->exists && ($verifiedPasswordHashes[$existingPasswordHash]
            ??= Hash::check($password, $existingPasswordHash));
        $user->username = $username;
        $user->email = $email;
        $user->password_hash = $passwordMatches ? $user->password_hash : $passwordHash;
        $user->status = 'active';
        $user->user_type = 'user';
        $user->is_system = false;
        $user->is_assignable = true;
        $user->must_change_password = false;
        $user->locked_at = null;
        $user->metadata = [
            ...((array) ($user->metadata ?? [])),
            'created_via' => 'artisan:iam:prepare-meteorology-lms-identities',
            'identity_type' => $identityType,
            'development_account' => true,
            'curriculum_id' => self::CURRICULUM_ID,
            'academic_period_id' => self::ACADEMIC_PERIOD_ID,
        ];

        $wasExisting = $user->exists;
        $dirty = $user->isDirty();
        $user->saveOrFail();
        if ($wasExisting && $dirty) {
            $result['users_updated']++;
        }
        if ($passwordMatches) {
            $result['passwords_already_matched']++;
        }

        $profile = IamUserProfiles::query()->where('id_iam_users', $user->getKey())->first();
        $profileWasExisting = $profile !== null;
        $profile ??= new IamUserProfiles();
        $profile->id_iam_users = $user->getKey();
        $profile->full_name = $fullName;
        [$firstName, $lastName] = $this->splitName($fullName);
        $profile->first_name = $firstName;
        $profile->last_name = $lastName;
        $profile->locale = 'id';
        $profile->timezone = 'Asia/Jakarta';
        $profileDirty = $profile->isDirty();
        $profile->saveOrFail();
        if (! $profileWasExisting) {
            $result['profiles_created']++;
        } elseif ($profileDirty) {
            $result['profiles_updated']++;
        }

        $mapping ??= new IamUsersMapping();
        $mappingWasExisting = $mapping->exists;
        $userMappingConflict = IamUsersMapping::query()
            ->where('id_iam_users', $user->getKey())
            ->when($mapping->exists, fn ($query) => $query->whereKeyNot($mapping->getKey()))
            ->exists();
        if ($userMappingConflict) {
            throw new RuntimeException("Akun IAM {$username} sudah terhubung ke identitas lain.");
        }

        $mapping->id_iam_users = $user->getKey();
        $mapping->{$mappingColumn} = $identityId;
        $mappingDirty = $mapping->isDirty();
        $mapping->saveOrFail();
        if (! $mappingWasExisting) {
            $result['mappings_created']++;
        } elseif ($mappingDirty) {
            $result['mappings_updated']++;
        }

        $roleExists = IamUserRoles::query()
            ->where('id_iam_users', $user->getKey())
            ->where('id_iam_roles', $roleId)
            ->exists();
        if (! $roleExists) {
            $role = new IamUserRoles();
            $role->id_iam_users = $user->getKey();
            $role->id_iam_roles = $roleId;
            $role->saveOrFail();
            $result['roles_assigned']++;
        }
    }

    /** @return array{0: string, 1: string|null} */
    private function splitName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName), 2) ?: [];

        return [(string) ($parts[0] ?? ''), $parts[1] ?? null];
    }
}
