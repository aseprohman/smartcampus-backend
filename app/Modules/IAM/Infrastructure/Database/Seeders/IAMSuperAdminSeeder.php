<?php

namespace App\Modules\IAM\Infrastructure\Database\Seeders;

use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserProfiles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

final class IAMSuperAdminSeeder extends Seeder
{
    private const DEFAULT_EMAIL = 'superadmin@local.test';

    private const DEFAULT_PASSWORD = 'dev-only-change-me';

    public function run(): void
    {
        if (
            ! Schema::hasTable('iam_roles')
            || ! Schema::hasTable('iam_users')
            || ! Schema::hasTable('iam_user_profiles')
            || ! Schema::hasTable('iam_user_roles')
        ) {
            return;
        }

        $email = $this->resolveEmail();
        $password = $this->resolvePassword();

        $role = IamRoles::query()
            ->withTrashed()
            ->firstOrNew(['code' => $this->superAdminRoleCode()]);

        $role->name = 'Super Admin';
        $role->description = 'Full administrative access to the platform.';
        $role->status = 'active';
        $role->is_system = true;
        $role->is_assignable = false;
        $role->deleted_at = null;
        $role->deleted_by = null;

        if ($role->isDirty()) {
            $role->saveOrFail();
        }

        $user = $this->resolveUser($email);
        $user->username = $this->resolveUsername($email);
        $user->email = $email;
        $user->password_hash = $this->resolvePasswordHash($user, $password);
        $user->status = 'active';
        $user->user_type = $this->superAdminUserType();
        $user->is_system = true;
        $user->is_assignable = false;
        $user->id_iam_password_policies = $this->resolvePasswordPolicyId();
        $user->must_change_password = $this->shouldForcePasswordChange();
        $user->metadata = [
            'seeded' => true,
            'seed_source' => 'app/Modules/IAM/Infrastructure/Database/Seeders/IAMSuperAdminSeeder.php',
        ];
        $user->deleted_at = null;
        $user->deleted_by = null;

        if ($user->isDirty()) {
            $user->saveOrFail();
        }

        $profile = IamUserProfiles::query()
            ->withTrashed()
            ->firstOrNew(['id_iam_users' => $user->getKey()]);

        $profile->first_name = 'Super';
        $profile->last_name = 'Admin';
        $profile->full_name = 'Super Admin';
        $profile->locale = app()->getLocale();
        $profile->timezone = config('app.timezone');
        $profile->deleted_at = null;
        $profile->deleted_by = null;

        if ($profile->isDirty()) {
            $profile->saveOrFail();
        }

        if (! $user->userRoles()->where('id_iam_roles', $role->getKey())->exists()) {
            $userRole = new IamUserRoles();
            $userRole->id_iam_users = $user->getKey();
            $userRole->id_iam_roles = $role->getKey();
            $userRole->saveOrFail();
        }
    }

    private function resolveUser(string $email): IamUsers
    {
        $user = IamUsers::query()
            ->withTrashed()
            ->where('user_type', $this->superAdminUserType())
            ->where('is_system', true)
            ->orderByDesc('updated_at')
            ->first();

        if (! $user instanceof IamUsers) {
            $user = IamUsers::query()
                ->withTrashed()
                ->where('email', $email)
                ->first();
        }

        return $user ?? new IamUsers();
    }

    private function resolveEmail(): string
    {
        $email = Str::lower(trim((string) env('IAM_SUPER_ADMIN_EMAIL', self::DEFAULT_EMAIL)));

        if ($email === '') {
            return self::DEFAULT_EMAIL;
        }

        return $email;
    }

    private function resolvePassword(): string
    {
        $password = trim((string) env('IAM_SUPER_ADMIN_PASSWORD', ''));

        if ($password !== '') {
            return $password;
        }

        return self::DEFAULT_PASSWORD;
    }

    private function shouldForcePasswordChange(): bool
    {
        return trim((string) env('IAM_SUPER_ADMIN_PASSWORD', '')) === '';
    }

    private function resolveUsername(string $email): string
    {
        $username = Str::lower(trim(Str::before($email, '@')));

        if ($username === '') {
            return 'superadmin';
        }

        return $username;
    }

    private function resolvePasswordHash(IamUsers $user, string $password): string
    {
        if ($user->exists && $user->password_hash !== null && Hash::check($password, (string) $user->password_hash)) {
            return (string) $user->password_hash;
        }

        return Hash::make($password);
    }

    private function resolvePasswordPolicyId(): ?string
    {
        return IamPasswordPolicies::query()
            ->active()
            ->default()
            ->value('id');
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
