<?php

namespace Tests\Modules\IAM\Feature\Commands;

use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class CreateSuperAdminUserCommandTest extends IamFeatureTestCase
{
    public function test_command_creates_new_super_admin_user_and_assigns_role(): void
    {
        config([
            'iam.super_admin.role_code' => 'super_admin',
            'iam.super_admin.user_type' => 'super_admin',
        ]);

        $role = IamRoles::query()->firstOrCreate(
            ['code' => 'super_admin'],
            [
                'name' => 'Super Admin',
                'status' => 'active',
                'is_system' => true,
                'is_assignable' => false,
                'metadata' => [],
            ]
        );

        $policy = IamPasswordPolicies::query()->firstOrCreate(
            ['code' => 'default'],
            [
                'name' => 'Default',
                'status' => 'active',
                'is_default' => true,
                'min_length' => 12,
                'require_uppercase' => true,
                'require_lowercase' => true,
                'require_numbers' => true,
                'require_symbols' => false,
                'password_history_count' => 3,
                'min_age_days' => 0,
                'lockout_attempts' => 5,
                'lockout_duration_minutes' => 30,
            ]
        );

        $policy->status = 'active';
        $policy->is_default = true;
        $policy->save();

        $this->artisan('iam:user:create-super-admin', [
            'username' => 'ops-root',
            '--email' => 'ops-root@example.test',
            '--password' => 'Secret123!456',
            '--name' => 'Ops Root',
        ])
            ->expectsOutputToContain('Super admin user berhasil dibuat.')
            ->expectsOutputToContain('username: ops-root')
            ->expectsOutputToContain('role: super_admin')
            ->assertSuccessful();

        self::assertSame('super_admin', config('iam.super_admin.role_code'));
        self::assertSame('super_admin', config('iam.super_admin.user_type'));
        self::assertSame('active', $policy->status);
        self::assertSame('super_admin', $role->code);
    }

    public function test_command_rejects_duplicate_username(): void
    {
        config([
            'iam.super_admin.role_code' => 'super_admin',
            'iam.super_admin.user_type' => 'super_admin',
        ]);

        IamRoles::query()->firstOrCreate(
            ['code' => 'super_admin'],
            [
                'name' => 'Super Admin',
                'status' => 'active',
                'is_system' => true,
                'is_assignable' => false,
                'metadata' => [],
            ]
        );

        $this->createUser([
            'username' => 'existing-root',
            'email' => 'existing-root@example.test',
        ]);

        $this->artisan('iam:user:create-super-admin', [
            'username' => 'existing-root',
            '--email' => 'other@example.test',
            '--password' => 'Secret123!456',
        ])
            ->expectsOutputToContain('Username "existing-root" sudah digunakan.')
            ->assertFailed();
    }

    public function test_command_uses_configured_super_admin_role_code(): void
    {
        config([
            'iam.super_admin.role_code' => 'masked-super-admin',
            'iam.super_admin.user_type' => 'super_admin',
        ]);

        $role = IamRoles::query()->create([
            'code' => 'masked-super-admin',
            'name' => 'Masked Super Admin',
            'status' => 'active',
            'is_system' => true,
            'is_assignable' => false,
            'metadata' => [],
        ]);

        $policy = IamPasswordPolicies::query()->firstOrCreate(
            ['code' => 'default'],
            [
                'name' => 'Default',
                'status' => 'active',
                'is_default' => true,
                'min_length' => 12,
                'require_uppercase' => true,
                'require_lowercase' => true,
                'require_numbers' => true,
                'require_symbols' => false,
                'password_history_count' => 3,
                'min_age_days' => 0,
                'lockout_attempts' => 5,
                'lockout_duration_minutes' => 30,
            ]
        );

        $policy->status = 'active';
        $policy->is_default = true;
        $policy->save();

        $this->artisan('iam:user:create-super-admin', [
            'username' => 'masked-root',
            '--email' => 'masked-root@example.test',
            '--password' => 'Secret123!456',
        ])
            ->expectsOutputToContain('role: masked-super-admin')
            ->assertSuccessful();

        self::assertSame('masked-super-admin', config('iam.super_admin.role_code'));
        self::assertSame('Masked Super Admin', $role->name);
    }
}
