<?php

namespace Tests\Modules\IAM\Feature\Commands;

use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Support\Facades\Hash;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class UpdateUserPasswordByUsernameCommandTest extends IamFeatureTestCase
{
    public function test_command_updates_password_by_username(): void
    {
        $user = $this->createUser([
            'username' => 'root-operator',
            'email' => 'root-operator@example.test',
            'must_change_password' => false,
        ]);

        $this->artisan('iam:user:update-password', [
            'username' => 'root-operator',
            '--password' => 'NewSecret123!456',
            '--must-change-password' => true,
        ])
            ->expectsOutputToContain('Password user berhasil diperbarui.')
            ->expectsOutputToContain('username: root-operator')
            ->expectsOutputToContain('must_change_password: true')
            ->assertSuccessful();

        $user->refresh();

        self::assertTrue(Hash::check('NewSecret123!456', (string) $user->password_hash));
        self::assertTrue((bool) $user->must_change_password);
    }

    public function test_command_rejects_unknown_username(): void
    {
        $this->artisan('iam:user:update-password', [
            'username' => 'missing-user',
            '--password' => 'NewSecret123!456',
        ])
            ->expectsOutputToContain('User dengan username "missing-user" tidak ditemukan.')
            ->assertFailed();
    }

    public function test_command_can_clear_must_change_password_flag(): void
    {
        $user = $this->createUser([
            'username' => 'flagged-user',
            'email' => 'flagged-user@example.test',
            'must_change_password' => true,
        ]);

        $this->artisan('iam:user:update-password', [
            'username' => 'flagged-user',
            '--password' => 'AnotherSecret123!456',
            '--clear-must-change-password' => true,
        ])
            ->expectsOutputToContain('must_change_password: false')
            ->assertSuccessful();

        $user->refresh();

        self::assertTrue(Hash::check('AnotherSecret123!456', (string) $user->password_hash));
        self::assertFalse((bool) $user->must_change_password);
    }
}
