<?php

namespace App\Modules\IAM\Application\Commands;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\SecurityEventService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserProfiles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

final class CreateSuperAdminUserCommand extends Command
{
    protected $signature = 'iam:user:create-super-admin
        {username : Username baru untuk akun super_admin}
        {--email= : Email akun, default <username>@local.test}
        {--password= : Password awal akun, akan digenerate jika kosong}
        {--name= : Nama lengkap profil}
        {--must-change-password : Paksa ganti password saat login pertama}';

    protected $description = 'Create a new IAM user with the super_admin role.';

    public function __construct(
        private readonly TransactionManagerInterface $transactions,
        private readonly IamAuditLoggerService $auditLogger,
        private readonly SecurityEventService $securityEvents,
        private readonly IamCacheService $cache,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $superAdminRoleCode = $this->superAdminRoleCode();
        $superAdminUserType = $this->superAdminUserType();
        $username = Str::lower(trim((string) $this->argument('username')));
        $email = $this->normalizeEmail($username, (string) $this->option('email'));
        $providedPassword = trim((string) $this->option('password'));
        $generatedPassword = $providedPassword === '' ? Str::password(24) : $providedPassword;
        $fullName = $this->normalizeName($username, (string) $this->option('name'));
        $mustChangePassword = (bool) $this->option('must-change-password') || $providedPassword === '';

        $validator = Validator::make([
            'username' => $username,
            'email' => $email,
            'password' => $generatedPassword,
        ], [
            'username' => ['required', 'string', 'min:3', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'max:255'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        if (IamUsers::query()->withTrashed()->where('username', $username)->exists()) {
            $this->error(sprintf('Username "%s" sudah digunakan.', $username));

            return self::FAILURE;
        }

        if (IamUsers::query()->withTrashed()->where('email', $email)->exists()) {
            $this->error(sprintf('Email "%s" sudah digunakan.', $email));

            return self::FAILURE;
        }

        $role = IamRoles::query()
            ->where('code', $superAdminRoleCode)
            ->where('status', 'active')
            ->first();

        if (! $role instanceof IamRoles) {
            $this->error('Role super_admin aktif tidak ditemukan. Jalankan seeder IAM terlebih dahulu.');

            return self::FAILURE;
        }

        $user = $this->transactions->run(function () use (
            $username,
            $email,
            $generatedPassword,
            $fullName,
            $mustChangePassword,
            $role,
            $superAdminRoleCode,
            $superAdminUserType,
        ): IamUsers {
            $user = new IamUsers();
            $user->username = $username;
            $user->email = $email;
            $user->password_hash = Hash::make($generatedPassword);
            $user->status = 'active';
            $user->user_type = $superAdminUserType;
            $user->is_system = false;
            $user->is_assignable = true;
            $user->id_iam_password_policies = $this->defaultPasswordPolicyId();
            $user->must_change_password = $mustChangePassword;
            $user->email_verified_at = now();
            $user->metadata = [
                'created_via' => 'artisan:iam:user:create-super-admin',
                'role_code' => $superAdminRoleCode,
            ];
            $user->saveOrFail();

            $profile = new IamUserProfiles();
            $profile->id_iam_users = $user->getKey();
            $profile->full_name = $fullName;
            $profile->first_name = $this->firstNameFrom($fullName);
            $profile->last_name = $this->lastNameFrom($fullName);
            $profile->locale = app()->getLocale();
            $profile->timezone = (string) config('app.timezone');
            $profile->saveOrFail();

            $userRole = new IamUserRoles();
            $userRole->id_iam_users = $user->getKey();
            $userRole->id_iam_roles = $role->getKey();
            $userRole->saveOrFail();

            return $user->load(['profile', 'roles']);
        });

        $this->cache->invalidateUser((string) $user->getKey());
        $after = $this->auditLogger->snapshotModel($user);

        try {
            $this->auditLogger->recordMutation(
                action: 'iam.super_admin_user.created',
                entity: $user,
                before: null,
                after: $after,
                metadata: [
                    'role_code' => $superAdminRoleCode,
                    'created_via' => 'artisan',
                ],
                summary: 'Super admin user created',
            );

            $this->securityEvents->log(
                eventType: 'security',
                action: 'iam.super_admin_user.created',
                status: 'success',
                actorId: null,
                entityType: 'iam_user',
                entityId: (string) $user->getKey(),
                metadata: [
                    'role_code' => $superAdminRoleCode,
                    'created_via' => 'artisan',
                ],
                summary: 'Super admin user created'
            );
        } catch (Throwable) {
            $this->warn('Super admin user dibuat, tetapi audit/security logging gagal ditulis.');
        }

        $this->info('Super admin user berhasil dibuat.');
        $this->line(sprintf('user_id: %s', (string) $user->getKey()));
        $this->line(sprintf('username: %s', $username));
        $this->line(sprintf('email: %s', $email));
        $this->line(sprintf('role: %s', $superAdminRoleCode));

        if ($providedPassword === '') {
            $this->warn('Password dibuat otomatis. Simpan nilai ini sekarang karena tidak akan ditampilkan lagi.');
            $this->line(sprintf('generated_password: %s', $generatedPassword));
        } else {
            $this->line('password: menggunakan nilai yang Anda kirim lewat opsi --password');
        }

        return self::SUCCESS;
    }

    private function normalizeEmail(string $username, string $emailOption): string
    {
        $emailOption = Str::lower(trim($emailOption));

        if ($emailOption !== '') {
            return $emailOption;
        }

        return $username.'@local.test';
    }

    private function normalizeName(string $username, string $nameOption): string
    {
        $nameOption = trim($nameOption);

        if ($nameOption !== '') {
            return $nameOption;
        }

        return Str::of(str_replace(['.', '_', '-'], ' ', $username))
            ->title()
            ->value();
    }

    private function firstNameFrom(string $fullName): string
    {
        $parts = preg_split('/\s+/', trim($fullName)) ?: [];

        return (string) ($parts[0] ?? 'Super');
    }

    private function lastNameFrom(string $fullName): ?string
    {
        $parts = preg_split('/\s+/', trim($fullName)) ?: [];

        if (count($parts) <= 1) {
            return null;
        }

        return trim(implode(' ', array_slice($parts, 1)));
    }

    private function defaultPasswordPolicyId(): ?int
    {
        $id = IamPasswordPolicies::query()
            ->active()
            ->default()
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    private function superAdminRoleCode(): string
    {
        return strtolower(trim((string) config('iam.super_admin.role_code', 'super_admin')));
    }

    private function superAdminUserType(): string
    {
        return strtolower(trim((string) config('iam.super_admin.user_type', 'super_admin')));
    }
}
