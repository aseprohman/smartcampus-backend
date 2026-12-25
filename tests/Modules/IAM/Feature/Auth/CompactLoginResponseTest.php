<?php

namespace Tests\Modules\IAM\Feature\Auth;

use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class CompactLoginResponseTest extends IamFeatureTestCase
{
    public function test_login_success_returns_compact_payload_with_api_guard(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'compact-login-user',
            'email' => 'compact-login-user@example.test',
        ]);

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'identifier_type' => 'username',
            'password' => 'Secret123!',
            'guard' => 'web',
            'device_name' => 'React SPA',
        ], [
            'X-Request-Id' => '97000000-0000-4000-8000-000000000001',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Login processed successfully.')
            ->assertJsonPath('data.status', 'authenticated')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.username', $user->username)
            ->assertJsonPath('data.user.email', $user->email)
            ->assertJsonPath('data.session.guard', 'api')
            ->assertJsonPath('data.session.device_name', 'React SPA')
            ->assertJsonPath('data.challenge', null)
            ->assertJsonPath('meta.correlation_id', '97000000-0000-4000-8000-000000000001')
            ->assertJsonMissingPath('data.permissions')
            ->assertJsonMissingPath('data.roles')
            ->assertJsonMissingPath('data.scopes')
            ->assertJsonMissingPath('data.mahasiswa')
            ->assertJsonMissingPath('data.dosenstaff')
            ->assertJsonMissingPath('data.pmbcalon');
    }

    public function test_login_with_must_change_password_stays_compact(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'compact-must-change',
            'email' => 'compact-must-change@example.test',
            'must_change_password' => true,
        ]);

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'identifier_type' => 'username',
            'password' => 'Secret123!',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'authenticated')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.must_change_password', true)
            ->assertJsonPath('data.session.guard', 'api')
            ->assertJsonPath('data.challenge', null)
            ->assertJsonMissingPath('data.permissions')
            ->assertJsonMissingPath('data.roles')
            ->assertJsonMissingPath('data.scopes');
    }
}
