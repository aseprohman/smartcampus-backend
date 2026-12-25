<?php

namespace Tests\Modules\IAM\Feature\Auth;

use Laravel\Passport\Token;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class AuthGuardTest extends IamFeatureTestCase
{
    public function test_me_returns_authenticated_user_with_valid_passport_bearer_token(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'guard-valid',
            'email' => 'guard-valid@example.test',
        ]);

        $loginResponse = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'password' => 'Secret123!',
        ]);

        $loginResponse->assertOk();

        app('auth')->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$loginResponse->json('data.access_token'))
            ->getJson('/api/iam/auth/me')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.username', $user->username);
    }

    public function test_me_rejects_request_without_token(): void
    {
        $this->getJson('/api/iam/auth/me')
            ->assertStatus(401);
    }

    public function test_me_rejects_revoked_passport_token(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'guard-revoked',
            'email' => 'guard-revoked@example.test',
        ]);

        $loginResponse = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'password' => 'Secret123!',
        ]);

        $loginResponse->assertOk();

        Token::query()->where('user_id', $user->getPassportIdentifier())->update(['revoked' => true]);

        app('auth')->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$loginResponse->json('data.access_token'))
            ->getJson('/api/iam/auth/me')
            ->assertStatus(401);
    }

    public function test_me_rejects_inactive_user_even_with_valid_token(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'guard-inactive',
            'email' => 'guard-inactive@example.test',
        ]);

        $loginResponse = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'password' => 'Secret123!',
        ]);

        $loginResponse->assertOk();

        $user->status = 'inactive';
        $user->save();

        app('auth')->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$loginResponse->json('data.access_token'))
            ->getJson('/api/iam/auth/me')
            ->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'User account is not active.');
    }

    public function test_logout_with_bearer_token_revokes_current_token_and_blocks_future_me_requests(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'guard-logout',
            'email' => 'guard-logout@example.test',
        ]);

        $loginResponse = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'password' => 'Secret123!',
            'device_name' => 'Guard Regression Device',
        ]);

        $loginResponse->assertOk();
        $this->disablePermissionMiddleware();

        $accessToken = (string) $loginResponse->json('data.access_token');
        $sessionId = (string) $loginResponse->json('data.session.id');

        $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->postJson('/api/iam/auth/logout', [
                'session_id' => $sessionId,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tokens.0.type', 'access')
            ->assertJsonPath('data.tokens.0.revoked', true);

        app('auth')->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->getJson('/api/iam/auth/me')
            ->assertStatus(401);
    }
}
