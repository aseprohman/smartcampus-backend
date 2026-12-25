<?php

namespace App\Modules\IAM\Application\Commands;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\PasswordPolicyService;
use App\Modules\IAM\Application\Services\SecurityEventService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserProfiles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsersMapping;
use App\Modules\Mahasiswa\Infrastructure\Eloquent\Profil\Mahasiswa;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

final class CreateStudentUserCommand extends Command
{
    protected $signature = 'iam:user:create-student
        {nim : NIM mahasiswa yang sudah terdaftar}
        {--password= : Password awal; akan diminta secara interaktif jika kosong}
        {--must-change-password : Paksa ganti password saat login pertama}';

    protected $description = 'Create an IAM user for an existing student and assign the student role.';

    public function __construct(
        private readonly TransactionManagerInterface $transactions,
        private readonly IamAuditLoggerService $auditLogger,
        private readonly SecurityEventService $securityEvents,
        private readonly IamCacheService $cache,
        private readonly PasswordPolicyService $passwordPolicy,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $nim = trim((string) $this->argument('nim'));
        $username = Str::lower($nim);
        $password = (string) ($this->option('password') ?: $this->secret('Password awal'));

        $validator = Validator::make([
            'nim' => $nim,
            'username' => $username,
            'password' => $password,
        ], [
            'nim' => ['required', 'string', 'max:30'],
            'username' => ['required', 'string', 'min:3', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/'],
            'password' => $this->passwordPolicy->passwordRules(),
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $students = Mahasiswa::query()
            ->with('hrBiodata')
            ->whereRaw('LOWER(BTRIM(nim)) = ?', [Str::lower($nim)])
            ->limit(2)
            ->get();

        if ($students->isEmpty()) {
            $this->error(sprintf('Mahasiswa dengan NIM "%s" tidak ditemukan.', $nim));

            return self::FAILURE;
        }

        if ($students->count() > 1) {
            $this->error(sprintf('NIM "%s" terduplikasi pada tabel mahasiswa.', $nim));

            return self::FAILURE;
        }

        /** @var Mahasiswa $student */
        $student = $students->first();

        if (IamUsersMapping::query()->where('id_mahasiswa', $student->getKey())->exists()) {
            $this->error(sprintf('Mahasiswa dengan NIM "%s" sudah memiliki akun IAM.', $nim));

            return self::FAILURE;
        }

        if (IamUsers::query()->withTrashed()->whereRaw('LOWER(username) = ?', [$username])->exists()) {
            $this->error(sprintf('Username "%s" sudah digunakan.', $username));

            return self::FAILURE;
        }

        $role = IamRoles::query()
            ->where('code', 'student')
            ->where('status', 'active')
            ->first();

        if (! $role instanceof IamRoles) {
            $this->error('Role student aktif tidak ditemukan. Jalankan seeder IAM terlebih dahulu.');

            return self::FAILURE;
        }

        $email = $username.'@student.local.test';
        if (IamUsers::query()->withTrashed()->where('email', $email)->exists()) {
            $this->error(sprintf('Email IAM turunan "%s" sudah digunakan.', $email));

            return self::FAILURE;
        }

        $fullName = trim((string) ($student->hrBiodata?->nama_lengkap ?: $student->nim));

        $user = $this->transactions->run(function () use ($student, $role, $username, $email, $password, $fullName): IamUsers {
            $user = new IamUsers;
            $user->username = $username;
            $user->email = $email;
            $user->password_hash = Hash::make($password);
            $user->status = 'active';
            $user->user_type = 'student';
            $user->is_system = false;
            $user->is_assignable = true;
            $user->id_iam_password_policies = $this->defaultPasswordPolicyId();
            $user->must_change_password = (bool) $this->option('must-change-password');
            $user->email_verified_at = now();
            $user->metadata = [
                'created_via' => 'artisan:iam:user:create-student',
                'role_code' => 'student',
                'nim' => (string) $student->nim,
            ];
            $user->saveOrFail();

            $profile = new IamUserProfiles;
            $profile->id_iam_users = $user->getKey();
            $profile->full_name = $fullName;
            $profile->first_name = $this->firstNameFrom($fullName);
            $profile->last_name = $this->lastNameFrom($fullName);
            $profile->locale = app()->getLocale();
            $profile->timezone = (string) config('app.timezone');
            $profile->saveOrFail();

            $userRole = new IamUserRoles;
            $userRole->id_iam_users = $user->getKey();
            $userRole->id_iam_roles = $role->getKey();
            $userRole->saveOrFail();

            $mapping = new IamUsersMapping;
            $mapping->id_iam_users = $user->getKey();
            $mapping->id_mahasiswa = $student->getKey();
            $mapping->saveOrFail();

            return $user->load(['profile', 'roles', 'mapping']);
        });

        $this->cache->invalidateUser((string) $user->getKey());

        try {
            $this->auditLogger->recordMutation(
                action: 'iam.student_user.created',
                entity: $user,
                before: null,
                after: $this->auditLogger->snapshotModel($user),
                metadata: [
                    'role_code' => 'student',
                    'student_id' => (string) $student->getKey(),
                    'created_via' => 'artisan',
                ],
                summary: 'Student IAM user created',
            );

            $this->securityEvents->log(
                eventType: 'security',
                action: 'iam.student_user.created',
                status: 'success',
                actorId: null,
                entityType: 'iam_user',
                entityId: (string) $user->getKey(),
                metadata: [
                    'role_code' => 'student',
                    'student_id' => (string) $student->getKey(),
                    'created_via' => 'artisan',
                ],
                summary: 'Student IAM user created',
            );
        } catch (Throwable) {
            $this->warn('Akun mahasiswa dibuat, tetapi audit/security logging gagal ditulis.');
        }

        $this->info('Akun IAM mahasiswa berhasil dibuat.');
        $this->line(sprintf('user_id: %s', (string) $user->getKey()));
        $this->line(sprintf('mahasiswa_id: %s', (string) $student->getKey()));
        $this->line(sprintf('nim/username: %s', $username));
        $this->line('role: student');

        return self::SUCCESS;
    }

    private function defaultPasswordPolicyId(): ?int
    {
        $id = IamPasswordPolicies::query()
            ->active()
            ->default()
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    private function firstNameFrom(string $fullName): string
    {
        $parts = preg_split('/\s+/', trim($fullName)) ?: [];

        return (string) ($parts[0] ?? 'Mahasiswa');
    }

    private function lastNameFrom(string $fullName): ?string
    {
        $parts = preg_split('/\s+/', trim($fullName)) ?: [];

        return count($parts) > 1 ? trim(implode(' ', array_slice($parts, 1))) : null;
    }
}
